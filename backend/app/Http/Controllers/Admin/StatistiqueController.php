<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ordonnance;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\ReservationLigne;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Statistiques de la plateforme (autorisation "statistiques") */
class StatistiqueController extends Controller
{
    /** GET /api/admin/statistiques?jours=30 */
    public function index(Request $request)
    {
        $jours = (int) ($request->validate(['jours' => 'nullable|in:7,30,90,365'])['jours'] ?? 30);
        $depuis = now()->subDays($jours - 1)->startOfDay();

        $reservations = Reservation::where('created_at', '>=', $depuis);
        $parStatut = (clone $reservations)->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');
        $total = (int) $parStatut->sum();
        $refusees = (int) ($parStatut['refusee'] ?? 0);
        $traitees = $total - (int) ($parStatut['attente'] ?? 0) - (int) ($parStatut['annulee'] ?? 0);

        // Réservations par jour (jours sans réservation inclus, pour un graphique continu)
        $parJour = (clone $reservations)
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as total')
            ->groupBy('jour')
            ->pluck('total', 'jour');
        $serie = collect(range(0, $jours - 1))->map(function ($i) use ($depuis, $parJour) {
            $jour = $depuis->copy()->addDays($i)->toDateString();
            return ['jour' => $jour, 'total' => (int) ($parJour[$jour] ?? 0)];
        });

        $lignes = ReservationLigne::query()
            ->whereHas('reservation', fn ($q) => $q->where('created_at', '>=', $depuis));

        return response()->json([
            'periode' => ['jours' => $jours, 'depuis' => $depuis->toDateString()],
            'utilisateurs' => [
                'total'      => User::count(),
                'parRole'    => User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
                'nouveaux'   => User::where('created_at', '>=', $depuis)->count(),
                'actifs'     => User::where('derniere_connexion', '>=', $depuis)->count(),
                'suspendus'  => User::where('actif', false)->count(),
            ],
            'pharmacies' => [
                'parStatut' => Pharmacie::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
                'deGarde'   => Pharmacie::where('statut', 'active')->where('est_de_garde', true)->count(),
            ],
            'reservations' => [
                'total'           => $total,
                'parStatut'       => $parStatut,
                'parJour'         => $serie,
                'tauxRefus'       => $traitees > 0 ? round($refusees / $traitees * 100, 1) : 0,
                'montantRecupere' => (int) (clone $reservations)->where('statut', 'recuperee')->sum('total'),
            ],
            'ordonnancesScannees' => Ordonnance::where('created_at', '>=', $depuis)->count(),
            // Ce que les patients demandent le plus
            'medicamentsDemandes' => (clone $lignes)
                ->selectRaw('nom, SUM(quantite) as quantite, COUNT(*) as demandes')
                ->groupBy('nom')->orderByDesc('demandes')->limit(10)->get(),
            // Refus pour manque de stock : où le réseau de pharmacies ne répond pas à la demande
            'refusParMotif' => Reservation::where('created_at', '>=', $depuis)->where('statut', 'refusee')
                ->selectRaw("COALESCE(motif_refus, 'Non précisé') as motif, COUNT(*) as total")
                ->groupBy('motif')->orderByDesc('total')->get(),
            'pharmaciesLesPlusActives' => Pharmacie::where('statut', 'active')
                ->withCount(['reservations as total' => fn ($q) => $q->where('created_at', '>=', $depuis)])
                ->orderByDesc('total')->limit(5)->get(['id', 'nom', 'quartier'])
                ->map(fn ($p) => ['nom' => $p->nom, 'quartier' => $p->quartier, 'total' => $p->total]),
        ]);
    }
}
