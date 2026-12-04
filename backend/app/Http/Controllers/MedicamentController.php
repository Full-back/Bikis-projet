<?php

namespace App\Http\Controllers;

use App\Models\Medicament;
use App\Models\Stock;
use Illuminate\Http\Request;

class MedicamentController extends Controller
{
    /**
     * GET /api/medicaments/recherche?q=doliprane&lat=-4.26&lng=15.24
     *
     * Renvoie le même format que l'ancien mock (pharmacySearchService.js) :
     * { medicines: [...], pharmacies: [...], alternatives: ["Nom", ...] }
     */
    public function recherche(Request $request)
    {
        $data = $request->validate([
            'q'   => 'required|string|min:2|max:100',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $q = Medicament::normaliser($data['q']);
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        // 1) Médicaments correspondants : nom, DCI, code-barres ou alias
        $medicaments = Medicament::query()
            ->where(function ($query) use ($data, $q) {
                $query->where('nom', 'like', '%' . $data['q'] . '%')
                    ->orWhere('dci', 'like', '%' . $data['q'] . '%')
                    ->orWhere('code_barre', $data['q'])
                    ->orWhere('slug', 'like', '%' . $q . '%')
                    ->orWhereHas('alias', fn ($a) => $a->where('alias_normalise', 'like', '%' . $q . '%'));
            })
            ->with('alternatives:id,nom')
            ->limit(20)
            ->get();

        // 2) Stocks disponibles (pas en rupture) dans les pharmacies actives
        $stocks = Stock::query()
            ->whereIn('medicament_id', $medicaments->pluck('id'))
            ->where('statut', '!=', 'rupture')
            ->whereHas('pharmacie', fn ($p) => $p->where('actif', true))
            ->with(['pharmacie', 'medicament'])
            ->get();

        $pharmacies = $stocks->map(function (Stock $stock) use ($lat, $lng) {
            $pharmacie = $stock->pharmacie;

            return [
                'id'           => $pharmacie->slug,
                'name'         => $pharmacie->nom,
                'status'       => $pharmacie->estOuverte() ? 'ouverte' : 'fermée',
                'deGarde'      => $pharmacie->est_de_garde,
                'closingTime'  => $pharmacie->heure_fermeture ? substr($pharmacie->heure_fermeture, 0, 2) . 'h' : null,
                'distanceKm'   => $pharmacie->distanceKm($lat, $lng),
                'telephone'    => $pharmacie->telephone,
                'quartier'     => $pharmacie->quartier,
                'medicineId'   => $stock->medicament->slug,
                'medicineName' => $stock->medicament->nom,
                'dosage'       => $stock->medicament->dosage,
                'stock'        => $stock->statut,
                'prixUnitaire' => $stock->prix_unitaire,
            ];
        })
            // Plus proche d'abord (sans GPS : distance inconnue en dernier), puis moins cher
            ->sortBy([
                fn ($a, $b) => ($a['distanceKm'] ?? INF) <=> ($b['distanceKm'] ?? INF),
                fn ($a, $b) => $a['prixUnitaire'] <=> $b['prixUnitaire'],
            ])
            ->values();

        $medicines = $medicaments->map(fn (Medicament $m) => [
            'id'                => $m->slug,
            'code'              => $m->code_barre,
            'nom'               => $m->nom,
            'dci'               => $m->dci,
            'dosage'            => $m->dosage,
            'forme'             => $m->forme,
            'ordonnance'        => $m->ordonnance_requise,
        ])->values();

        $alternatives = $medicaments
            ->flatMap(fn (Medicament $m) => $m->alternatives->pluck('nom'))
            ->unique()
            ->values();

        return response()->json([
            'medicines'    => $medicines,
            'pharmacies'   => $pharmacies,
            'alternatives' => $alternatives,
        ]);
    }
}
