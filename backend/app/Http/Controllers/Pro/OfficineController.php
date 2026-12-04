<?php

namespace App\Http\Controllers\Pro;

use App\Http\Controllers\Controller;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\Stock;
use Illuminate\Http\Request;

/**
 * Espace pharmacie : informations de l'officine + tableau de bord.
 * La pharmacie est TOUJOURS celle du compte connecté (jamais un id envoyé par le client).
 */
class OfficineController extends Controller
{
    /** GET /api/pro/officine */
    public function show(Request $request)
    {
        return response()->json($this->versApi($request->user()->pharmacie));
    }

    /** PUT /api/pro/officine */
    public function update(Request $request)
    {
        $data = $request->validate([
            'nom'             => 'required|string|max:120',
            'telephone'       => 'nullable|string|max:30',
            'adresse'         => 'nullable|string|max:200',
            'quartier'        => 'nullable|string|max:80',
            'repere'          => 'nullable|string|max:200',
            'latitude'        => 'nullable|numeric|between:-90,90',
            'longitude'       => 'nullable|numeric|between:-180,180',
            'heure_ouverture' => 'nullable|date_format:H:i',
            'heure_fermeture' => 'nullable|date_format:H:i',
            'est_de_garde'    => 'boolean',
        ]);

        $pharmacie = $request->user()->pharmacie;
        $pharmacie->update($data);

        return response()->json($this->versApi($pharmacie->fresh()));
    }

    /** GET /api/pro/tableau-de-bord : chiffres du jour */
    public function tableauDeBord(Request $request)
    {
        $pharmacieId = $request->user()->pharmacie_id;

        $parStatut = Reservation::where('pharmacie_id', $pharmacieId)
            ->whereIn('statut', Reservation::EN_COURS)
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $stocks = Stock::where('pharmacie_id', $pharmacieId)
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        return response()->json([
            'reservations' => [
                'attente'  => (int) ($parStatut['attente'] ?? 0),
                'acceptee' => (int) ($parStatut['acceptee'] ?? 0),
                'prete'    => (int) ($parStatut['prete'] ?? 0),
                'recupereesAujourdhui' => Reservation::where('pharmacie_id', $pharmacieId)
                    ->where('statut', 'recuperee')
                    ->whereDate('updated_at', today())
                    ->count(),
            ],
            'stocks' => [
                'total'   => (int) $stocks->sum(),
                'limite'  => (int) ($stocks['limite'] ?? 0),
                'rupture' => (int) ($stocks['rupture'] ?? 0),
            ],
        ]);
    }

    private function versApi(Pharmacie $pharmacie): array
    {
        return [
            'id'             => $pharmacie->slug,
            'nom'            => $pharmacie->nom,
            'telephone'      => $pharmacie->telephone,
            'adresse'        => $pharmacie->adresse,
            'quartier'       => $pharmacie->quartier,
            'repere'         => $pharmacie->repere,
            'latitude'       => $pharmacie->latitude,
            'longitude'      => $pharmacie->longitude,
            'heureOuverture' => $pharmacie->heure_ouverture ? substr($pharmacie->heure_ouverture, 0, 5) : null,
            'heureFermeture' => $pharmacie->heure_fermeture ? substr($pharmacie->heure_fermeture, 0, 5) : null,
            'estDeGarde'     => $pharmacie->est_de_garde,
            'ouverte'        => $pharmacie->estOuverte(),
            'actif'          => $pharmacie->actif,
        ];
    }
}
