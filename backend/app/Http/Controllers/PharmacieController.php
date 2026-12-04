<?php

namespace App\Http\Controllers;

use App\Models\Pharmacie;
use App\Models\Stock;
use Illuminate\Http\Request;

class PharmacieController extends Controller
{
    /**
     * GET /api/pharmacies/{slug}?lat=-4.26&lng=15.24
     *
     * Fiche d'une pharmacie avec tous ses stocks (ruptures comprises,
     * pour pouvoir afficher "2/3 disponibles").
     * Même format que pharmaciesMock côté frontend.
     */
    public function show(Request $request, string $slug)
    {
        $data = $request->validate([
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $pharmacie = Pharmacie::where('slug', $slug)
            ->where('actif', true)
            ->with('stocks.medicament')
            ->first();

        if (! $pharmacie) {
            return response()->json(['message' => 'Pharmacie introuvable.'], 404);
        }

        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        return response()->json([
            'id'          => $pharmacie->slug,
            'name'        => $pharmacie->nom,
            'status'      => $pharmacie->estOuverte() ? 'ouverte' : 'fermée',
            'deGarde'     => $pharmacie->est_de_garde,
            'openingTime' => $this->formatHeure($pharmacie->heure_ouverture),
            'closingTime' => $this->formatHeure($pharmacie->heure_fermeture),
            'distanceKm'  => $pharmacie->distanceKm($lat, $lng),
            'telephone'   => $pharmacie->telephone,
            'address'     => $pharmacie->adresse,
            'quartier'    => $pharmacie->quartier,
            'repere'      => $pharmacie->repere,
            'latitude'    => $pharmacie->latitude,
            'longitude'   => $pharmacie->longitude,
            'medicines'   => $pharmacie->stocks->map(fn (Stock $stock) => [
                'id'           => $stock->medicament->slug,
                'name'         => $stock->medicament->nom,
                'dosage'       => $stock->medicament->dosage,
                'prixUnitaire' => $stock->prix_unitaire,
                'stock'        => $stock->statut,
            ])->values(),
        ]);
    }

    /** "08:00:00" -> "08h" ; "08:30:00" -> "08h30" */
    private function formatHeure(?string $heure): ?string
    {
        if (! $heure) {
            return null;
        }
        [$h, $m] = explode(':', $heure);

        return $h . 'h' . ($m !== '00' ? $m : '');
    }
}
