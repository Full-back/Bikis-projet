<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Medicament;
use App\Models\Ordonnance;
use App\Models\Pharmacie;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\Stock;
use App\Services\NotificationPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Réservations du client connecté. Chaque requête est limitée aux réservations
 * de l'utilisateur (user_id) : impossible de voir ou modifier celles d'un autre.
 */
class ReservationController extends Controller
{
    /** Durée pour venir récupérer une réservation prête */

    /** GET /api/reservations?filtre=toutes|en-cours|terminees */
    public function index(Request $request)
    {
        $filtre = $request->validate(['filtre' => 'nullable|in:toutes,en-cours,terminees'])['filtre'] ?? 'toutes';

        $this->expirerEnRetard($request->user()->id);

        $reservations = Reservation::where('user_id', $request->user()->id)
            ->when($filtre === 'en-cours', fn ($q) => $q->whereIn('statut', Reservation::EN_COURS))
            ->when($filtre === 'terminees', fn ($q) => $q->whereIn('statut', Reservation::TERMINES))
            ->with(['pharmacie', 'lignes', 'historique'])
            ->latest()
            ->limit(100)
            ->get();

        return response()->json($reservations->map->versApi()->values());
    }

    /** GET /api/reservations/{id} */
    public function show(Request $request, int $id)
    {
        $this->expirerEnRetard($request->user()->id);

        return response()->json($this->trouver($request, $id)->versApi());
    }

    /**
     * POST /api/reservations
     * Corps : { "pharmacie": "jagger", "medicaments": [{ "id": "paracetamol", "quantite": 2 }] }
     * Les prix sont TOUJOURS lus dans la table stocks, jamais envoyés par le client.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'pharmacie'              => 'required|string|max:100',
            'medicaments'            => 'required|array|min:1|max:20',
            'medicaments.*.id'       => 'required|string|max:100|distinct',
            'medicaments.*.quantite' => 'required|integer|min:1|max:10',
            'ordonnance'             => 'nullable|integer',
        ]);

        // Ordonnance liée : seulement si elle appartient bien à ce client
        $ordonnanceId = isset($data['ordonnance'])
            ? Ordonnance::where('id', $data['ordonnance'])->where('user_id', $request->user()->id)->value('id')
            : null;

        $pharmacie = Pharmacie::where('slug', $data['pharmacie'])->where('actif', true)->first();
        if (! $pharmacie) {
            throw ValidationException::withMessages(['pharmacie' => 'Pharmacie introuvable.']);
        }

        $medicaments = Medicament::valides()->whereIn('slug', collect($data['medicaments'])->pluck('id'))->get()->keyBy('slug');
        $stocks = Stock::where('pharmacie_id', $pharmacie->id)
            ->whereIn('medicament_id', $medicaments->pluck('id'))
            ->get()
            ->keyBy('medicament_id');

        // Vérifie que chaque médicament existe et est disponible dans CETTE pharmacie
        $lignes = [];
        $indisponibles = [];
        foreach ($data['medicaments'] as $demande) {
            $medicament = $medicaments[$demande['id']] ?? null;
            $stock = $medicament ? ($stocks[$medicament->id] ?? null) : null;

            if (! $stock || $stock->statut === 'rupture') {
                $indisponibles[] = $medicament?->nom ?? $demande['id'];
                continue;
            }

            $lignes[] = [
                'medicament_id' => $medicament->id,
                'nom'           => $medicament->nom,
                'dosage'        => $medicament->dosage,
                'quantite'      => $demande['quantite'],
                'prix_unitaire' => $stock->prix_unitaire,
            ];
        }

        if ($indisponibles) {
            throw ValidationException::withMessages([
                'medicaments' => 'Plus disponible dans cette pharmacie : ' . implode(', ', $indisponibles) . '.',
            ]);
        }

        $reservation = DB::transaction(function () use ($request, $pharmacie, $lignes, $ordonnanceId) {
            $reservation = Reservation::create([
                'user_id'       => $request->user()->id,
                'pharmacie_id'  => $pharmacie->id,
                'ordonnance_id' => $ordonnanceId,
                'statut'        => 'attente',
                'total'         => collect($lignes)->sum(fn ($l) => $l['prix_unitaire'] * $l['quantite']),
                'code_retrait'  => Reservation::genererCode(),
                'delai_retrait' => now()->addHours((int) Parametre::get('delai_retrait_heures')),
            ]);
            $reservation->lignes()->createMany($lignes);
            $reservation->historique()->create(['statut' => 'attente', 'date' => now()]);

            return $reservation;
        });

        $reservation->load(['pharmacie', 'lignes', 'historique']);
        Activite::enregistrer('reservation.creee', $reservation,
            "Réservation N° {$reservation->id} chez {$pharmacie->nom} (" . number_format($reservation->total, 0, ',', ' ') . ' FCFA)');

        // Alerte la pharmacie sur ses appareils, APRÈS avoir répondu au client (il n'attend pas l'envoi)
        app()->terminating(fn () => NotificationPush::nouvelleReservation($reservation));

        return response()->json($reservation->versApi(), 201);
    }

    /** POST /api/reservations/{id}/annuler  (possible seulement avant "prête") */
    public function annuler(Request $request, int $id)
    {
        $reservation = $this->trouver($request, $id);

        if (! $reservation->peutPasserA('annulee')) {
            return response()->json(['message' => 'Cette réservation ne peut plus être annulée.'], 409);
        }

        $reservation->changerStatut('annulee');

        return response()->json($reservation->fresh(['pharmacie', 'lignes', 'historique'])->versApi());
    }

    /**
     * POST /api/reservations/{id}/simuler   (DÉVELOPPEMENT UNIQUEMENT)
     * Remplace la pharmacie tant que le dashboard n'existe pas : attente -> acceptee -> prete.
     */
    public function simuler(Request $request, int $id)
    {
        abort_unless(app()->isLocal(), 404);

        $reservation = $this->trouver($request, $id);
        $suivant = ['attente' => 'acceptee', 'acceptee' => 'prete'][$reservation->statut] ?? null;

        if (! $suivant) {
            return response()->json(['message' => 'Rien à simuler pour ce statut.'], 409);
        }

        $reservation->changerStatut($suivant);
        if ($suivant === 'prete') {
            // Le délai de retrait commence quand la commande est prête
            $reservation->update(['delai_retrait' => now()->addHours((int) Parametre::get('delai_retrait_heures'))]);
        }

        return response()->json($reservation->fresh(['pharmacie', 'lignes', 'historique'])->versApi());
    }

    /** Réservation de l'utilisateur connecté, ou 404 (même si elle appartient à un autre) */
    private function trouver(Request $request, int $id): Reservation
    {
        return Reservation::where('user_id', $request->user()->id)
            ->with(['pharmacie', 'lignes', 'historique'])
            ->findOrFail($id);
    }

    /** Passe en "expiree" les réservations en cours dont le délai de retrait est dépassé */
    private function expirerEnRetard(int $userId): void
    {
        Reservation::where('user_id', $userId)
            ->whereIn('statut', Reservation::EN_COURS)
            ->where('delai_retrait', '<', now())
            ->get()
            ->each(fn (Reservation $r) => $r->changerStatut('expiree'));
    }
}
