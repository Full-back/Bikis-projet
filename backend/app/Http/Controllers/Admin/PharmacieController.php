<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Supervision des pharmacies : activation, suspension, réactivation */
class PharmacieController extends Controller
{
    /** GET /api/admin/pharmacies?statut=en_attente|active|suspendue&q= */
    public function index(Request $request)
    {
        $data = $request->validate([
            'statut' => 'nullable|in:en_attente,active,suspendue',
            'q'      => 'nullable|string|max:100',
        ]);

        $pharmacies = Pharmacie::query()
            ->when($data['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('nom', 'like', "%{$t}%")->orWhere('quartier', 'like', "%{$t}%")->orWhere('telephone', 'like', "%{$t}%")))
            ->withCount(['stocks', 'comptes', 'reservations as reservations_30j' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))])
            // En attente d'abord : ce sont elles qui demandent une action
            ->orderByRaw("CASE statut WHEN 'en_attente' THEN 0 WHEN 'suspendue' THEN 1 ELSE 2 END")
            ->orderBy('nom')
            ->get();

        return response()->json([
            'pharmacies' => $pharmacies->map(fn (Pharmacie $p) => $this->versApi($p))->values(),
            'compteurs'  => Pharmacie::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
        ]);
    }

    /** GET /api/admin/pharmacies/{id} */
    public function show(int $id)
    {
        $pharmacie = Pharmacie::withCount(['stocks', 'reservations as reservations_30j' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))])
            ->findOrFail($id);

        $parStatut = Reservation::where('pharmacie_id', $id)->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');

        return response()->json($this->versApi($pharmacie) + [
            'adresse'   => $pharmacie->adresse,
            'repere'    => $pharmacie->repere,
            // Ex : "Lundi 08:00–20:00 · ... · Dimanche fermé"
            'horaires'  => collect($pharmacie->horairesApi())->map(fn ($j) => $j['nom'] . ' ' . ($j['ouverture'] ? "{$j['ouverture']}–{$j['fermeture']}" : 'fermé'))->implode(' · '),
            'position'  => $pharmacie->latitude ? [$pharmacie->latitude, $pharmacie->longitude] : null,
            'comptes'   => $pharmacie->comptes()->get(['id', 'name', 'email', 'actif', 'derniere_connexion'])->map(fn ($u) => [
                'id' => $u->id, 'nom' => $u->name, 'email' => $u->email, 'actif' => $u->actif,
                'derniereConnexion' => $u->derniere_connexion?->toIso8601String(),
            ]),
            'stocksParStatut'       => $pharmacie->stocks()->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'reservationsParStatut' => $parStatut,
            'activites' => Activite::where('cible_type', 'Pharmacie')->where('cible_id', $id)->latest('created_at')->limit(20)
                ->get()->map(fn (Activite $a) => ['description' => $a->description, 'date' => $a->created_at->toIso8601String(), 'details' => $a->details]),
        ]);
    }

    /** POST /api/admin/pharmacies/{id}/activer — valide une nouvelle pharmacie */
    public function activer(int $id)
    {
        $pharmacie = Pharmacie::findOrFail($id);
        if ($pharmacie->statut !== 'en_attente') {
            return response()->json(['message' => 'Seule une pharmacie en attente peut être activée.'], 409);
        }
        $pharmacie->changerStatut('active');
        Activite::enregistrer('pharmacie.activee', $pharmacie, "Pharmacie activée : {$pharmacie->nom}");

        return response()->json($this->versApi($pharmacie->fresh()));
    }

    /** POST /api/admin/pharmacies/{id}/suspendre  { motif } */
    public function suspendre(Request $request, int $id)
    {
        $motif = $request->validate(['motif' => 'required|string|min:3|max:255'])['motif'];
        $pharmacie = Pharmacie::findOrFail($id);
        if ($pharmacie->statut === 'suspendue') {
            return response()->json(['message' => 'Cette pharmacie est déjà suspendue.'], 409);
        }

        $ancien = $pharmacie->statut;
        $pharmacie->changerStatut('suspendue', $motif);
        Activite::enregistrer($ancien === 'en_attente' ? 'pharmacie.refusee' : 'pharmacie.suspendue', $pharmacie,
            ($ancien === 'en_attente' ? 'Demande refusée : ' : 'Pharmacie suspendue : ') . $pharmacie->nom, ['motif' => $motif]);

        return response()->json($this->versApi($pharmacie->fresh()));
    }

    /** POST /api/admin/pharmacies/{id}/reactiver */
    public function reactiver(int $id)
    {
        $pharmacie = Pharmacie::findOrFail($id);
        if ($pharmacie->statut !== 'suspendue') {
            return response()->json(['message' => 'Seule une pharmacie suspendue peut être réactivée.'], 409);
        }
        $pharmacie->changerStatut('active');
        Activite::enregistrer('pharmacie.reactivee', $pharmacie, "Pharmacie réactivée : {$pharmacie->nom}");

        return response()->json($this->versApi($pharmacie->fresh()));
    }

    /**
     * DELETE /api/admin/pharmacies/{id}  { motif, confirmation: "SUPPRIMER" }
     * Supprime définitivement la pharmacie, ses stocks, ses réservations
     * et les comptes pharmaciens qui lui sont rattachés.
     */
    public function supprimer(Request $request, int $id)
    {
        $data = $request->validate([
            'motif'        => 'required|string|min:3|max:255',
            'confirmation' => 'required|in:SUPPRIMER',
        ], ['confirmation.in' => 'Tapez SUPPRIMER pour confirmer.']);

        $pharmacie = Pharmacie::findOrFail($id);
        $nom = $pharmacie->nom;

        DB::transaction(function () use ($pharmacie) {
            // Pas de cascade sur reservations.pharmacie_id : suppression explicite
            Reservation::where('pharmacie_id', $pharmacie->id)->delete();

            $pharmacie->comptes()->get()->each(function (User $u) {
                $u->deconnecterPartout();
                DB::table('sessions')->where('user_id', $u->id)->delete();
                $u->delete();
            });

            $pharmacie->delete(); // stocks supprimés en cascade
        });

        Activite::enregistrer('pharmacie.supprimee', null, "Pharmacie supprimée définitivement : {$nom}", [
            'pharmacie_id' => $id,
            'motif'        => $data['motif'],
        ]);

        return response()->json(['message' => "La pharmacie {$nom} a été supprimée définitivement."]);
    }

    private function versApi(Pharmacie $p): array
    {
        return [
            'id'              => $p->id,
            'slug'            => $p->slug,
            'nom'             => $p->nom,
            'telephone'       => $p->telephone,
            'quartier'        => $p->quartier,
            'statut'          => $p->statut,
            'motifSuspension' => $p->motif_suspension,
            'estDeGarde'      => $p->est_de_garde,
            'nbStocks'        => $p->stocks_count ?? null,
            'nbComptes'       => $p->comptes_count ?? null,
            'reservations30j' => $p->reservations_30j ?? null,
            'creeeLe'         => $p->created_at?->toIso8601String(),
            'valideeLe'       => $p->validee_le?->toIso8601String(),
        ];
    }
}
