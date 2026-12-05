<?php

namespace App\Http\Controllers\Pro;

use App\Http\Controllers\Controller;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Demandes de réservation reçues par la pharmacie connectée.
 * Parcours : attente -> acceptee (ou refusee) -> prete -> recuperee.
 * Une réservation d'une autre pharmacie renvoie 404.
 */
class ReservationController extends Controller
{

    /** Motifs de refus proposés (le client les voit) */
    public const MOTIFS_REFUS = [
        'Produit en rupture',
        'Quantité insuffisante',
        'Ordonnance requise',
        'Pharmacie fermée',
        'Autre',
    ];

    /** GET /api/pro/reservations?filtre=a-traiter|en-cours|terminees|toutes */
    public function index(Request $request)
    {
        $filtre = $request->validate(['filtre' => 'nullable|in:a-traiter,en-cours,terminees,toutes'])['filtre'] ?? 'a-traiter';
        $pharmacieId = $request->user()->pharmacie_id;
        $this->expirerEnRetard($pharmacieId);

        $statuts = match ($filtre) {
            'a-traiter' => ['attente'],
            'en-cours'  => ['acceptee', 'prete'],
            'terminees' => Reservation::TERMINES,
            default     => null,
        };

        $reservations = Reservation::where('pharmacie_id', $pharmacieId)
            ->when($statuts, fn ($q) => $q->whereIn('statut', $statuts))
            ->with(['user:id,name,phone', 'lignes', 'historique'])
            // À traiter : la plus ancienne d'abord (premier arrivé, premier servi)
            ->orderBy('created_at', $filtre === 'a-traiter' ? 'asc' : 'desc')
            ->limit(100)
            ->get();

        return response()->json($reservations->map(fn (Reservation $r) => $this->versApi($r))->values());
    }

    /** GET /api/pro/reservations/{id} : détail + stock actuel de chaque ligne + ordonnance liée */
    public function show(Request $request, int $id)
    {
        $reservation = $this->trouver($request, $id)->load(['user:id,name,phone', 'lignes', 'historique', 'ordonnance']);

        return response()->json($this->versApi($reservation, detail: true));
    }

    /** POST /api/pro/reservations/{id}/accepter */
    public function accepter(Request $request, int $id)
    {
        $reservation = $this->trouver($request, $id)->load('lignes');

        // On n'accepte pas une demande qu'on ne peut pas servir : refuser, ou mettre le stock à jour d'abord
        $manquants = $this->lignesIndisponibles($reservation);
        if ($manquants) {
            return response()->json([
                'message' => 'Stock insuffisant pour : ' . implode(', ', $manquants) . '. Refusez la demande ou mettez le stock à jour.',
            ], 409);
        }

        return $this->transition($reservation, 'acceptee');
    }

    /** POST /api/pro/reservations/{id}/refuser  { motif: "Produit en rupture" } */
    public function refuser(Request $request, int $id)
    {
        $data = $request->validate([
            'motif'   => 'required|in:' . implode(',', self::MOTIFS_REFUS),
            'details' => 'nullable|string|max:200',
        ]);
        $motif = $data['motif'] === 'Autre' && ! empty($data['details']) ? trim($data['details']) : $data['motif'];

        return $this->transition($this->trouver($request, $id), 'refusee', $motif);
    }

    /** POST /api/pro/reservations/{id}/prete — le délai de retrait commence maintenant */
    public function prete(Request $request, int $id)
    {
        $reservation = $this->trouver($request, $id);
        if (! $reservation->peutPasserA('prete')) {
            return $this->transitionImpossible($reservation);
        }

        DB::transaction(function () use ($reservation) {
            $reservation->changerStatut('prete');
            $reservation->update(['delai_retrait' => now()->addHours((int) Parametre::get('delai_retrait_heures'))]);
        });

        return response()->json($this->versApi($reservation->fresh(['user:id,name,phone', 'lignes', 'historique'])));
    }

    /**
     * POST /api/pro/reservations/{id}/recuperee  { code: "AB3K9P" }
     * Le client montre son code de retrait ; le stock est décrémenté.
     */
    public function recuperee(Request $request, int $id)
    {
        $code = strtoupper(trim($request->validate(['code' => 'required|string|max:12'])['code']));
        $reservation = $this->trouver($request, $id)->load('lignes');

        if (! $reservation->peutPasserA('recuperee')) {
            return $this->transitionImpossible($reservation);
        }
        if (! hash_equals($reservation->code_retrait, $code)) {
            return response()->json(['message' => 'Code de retrait incorrect.'], 422);
        }

        // Verrou sur la réservation : deux clics simultanés ne décrémentent pas le stock deux fois
        $ok = DB::transaction(function () use ($reservation) {
            $verrouillee = Reservation::whereKey($reservation->id)->lockForUpdate()->first();
            if (! $verrouillee->peutPasserA('recuperee')) {
                return false;
            }
            foreach ($reservation->lignes as $ligne) {
                $stock = Stock::where('pharmacie_id', $reservation->pharmacie_id)
                    ->where('medicament_id', $ligne->medicament_id)
                    ->lockForUpdate()
                    ->first();
                if ($stock) {
                    $stock->quantite = max(0, $stock->quantite - $ligne->quantite);
                    $stock->statut = Stock::statutPour($stock->quantite);
                    $stock->save();
                }
            }
            $verrouillee->changerStatut('recuperee');

            return true;
        });
        if (! $ok) {
            return $this->transitionImpossible($reservation->fresh());
        }

        return response()->json($this->versApi($reservation->fresh(['user:id,name,phone', 'lignes', 'historique'])));
    }

    /** GET /api/pro/reservations/code/{code} — retrouver une réservation prête par son code */
    public function parCode(Request $request, string $code)
    {
        $reservation = Reservation::where('pharmacie_id', $request->user()->pharmacie_id)
            ->where('code_retrait', strtoupper(trim($code)))
            ->with(['user:id,name,phone', 'lignes', 'historique'])
            ->firstOrFail();

        return response()->json($this->versApi($reservation));
    }

    // ---------------------------------------------------------------------

    private function transition(Reservation $reservation, string $statut, ?string $motif = null)
    {
        // Relecture verrouillée : évite qu'une demande soit acceptée ET refusée en même temps
        $ok = DB::transaction(function () use ($reservation, $statut, $motif) {
            $verrouillee = Reservation::whereKey($reservation->id)->lockForUpdate()->first();
            if (! $verrouillee->peutPasserA($statut)) {
                return false;
            }
            $verrouillee->changerStatut($statut, $motif);

            return true;
        });
        if (! $ok) {
            return $this->transitionImpossible($reservation->fresh());
        }

        return response()->json($this->versApi($reservation->fresh(['user:id,name,phone', 'lignes', 'historique'])));
    }

    private function transitionImpossible(Reservation $reservation)
    {
        return response()->json([
            'message' => "Action impossible : cette demande est « {$reservation->statut} ».",
        ], 409);
    }

    /** Noms des médicaments dont le stock actuel ne couvre pas la quantité demandée */
    private function lignesIndisponibles(Reservation $reservation): array
    {
        $stocks = $this->stocksParMedicament($reservation);

        return $reservation->lignes
            ->filter(fn ($l) => ($stocks[$l->medicament_id]->quantite ?? 0) < $l->quantite)
            ->pluck('nom')
            ->all();
    }

    /** Stocks de la pharmacie pour les médicaments de la réservation, indexés par medicament_id */
    private function stocksParMedicament(Reservation $reservation)
    {
        return Stock::where('pharmacie_id', $reservation->pharmacie_id)
            ->whereIn('medicament_id', $reservation->lignes->pluck('medicament_id'))
            ->get()
            ->keyBy('medicament_id');
    }

    private function trouver(Request $request, int $id): Reservation
    {
        return Reservation::where('id', $id)
            ->where('pharmacie_id', $request->user()->pharmacie_id)
            ->firstOrFail();
    }

    private function expirerEnRetard(int $pharmacieId): void
    {
        Reservation::where('pharmacie_id', $pharmacieId)
            ->whereIn('statut', Reservation::EN_COURS)
            ->where('delai_retrait', '<', now())
            ->get()
            ->each(fn (Reservation $r) => $r->changerStatut('expiree'));
    }

    private function versApi(Reservation $r, bool $detail = false): array
    {
        $stocks = $detail ? $this->stocksParMedicament($r) : collect();

        $data = [
            'id'           => (string) $r->id,
            'statut'       => $r->statut,
            'client'       => [
                'nom'       => $r->user?->name,
                'telephone' => $r->user?->phone, // pour appeler le client si besoin
            ],
            'medicaments'  => $r->lignes->map(fn ($l) => [
                'nom'           => $l->nom,
                'dosage'        => $l->dosage,
                'quantite'      => $l->quantite,
                'prixUnitaire'  => $l->prix_unitaire,
                // Stock actuel (détail seulement) : aide à accepter ou refuser
                'stockActuel'   => $detail ? ($stocks[$l->medicament_id]->quantite ?? 0) : null,
                'disponible'    => $detail ? (($stocks[$l->medicament_id]->quantite ?? 0) >= $l->quantite) : null,
            ])->values(),
            'total'        => $r->total,
            'avecOrdonnance' => $r->ordonnance_id !== null,
            'delaiRetrait' => $r->delai_retrait?->toIso8601String(),
            'motifRefus'   => $r->motif_refus,
            'historique'   => $r->historique->map(fn ($e) => ['statut' => $e->statut, 'date' => $e->date->toIso8601String()])->values(),
            'creeLe'       => $r->created_at->toIso8601String(),
        ];

        if ($detail) {
            // Ordonnance transmise : liste des médicaments lus (pas de photo)
            $data['ordonnance'] = $r->ordonnance ? [
                'creeLe'      => $r->ordonnance->created_at->toIso8601String(),
                'medecin'     => $r->ordonnance->medecin,
                'medicaments' => $r->ordonnance->medicaments,
            ] : null;
            $data['motifsRefus'] = self::MOTIFS_REFUS;
        }

        return $data;
    }
}
