<?php

namespace App\Http\Controllers;

use App\Models\Pharmacie;
use App\Models\Stock;
use Illuminate\Http\Request;

class PharmacieController extends Controller
{
    /**
     * GET /api/pharmacies?lat=-4.26&lng=15.24&garde=1&q=jag
     *
     * Liste des pharmacies : ouvertes d'abord (de garde = ouverte), puis la plus proche.
     * garde=1 : seulement les pharmacies de garde. q : filtre sur le nom ou le quartier.
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'lat'   => 'nullable|numeric|between:-90,90',
            'lng'   => 'nullable|numeric|between:-180,180',
            'garde' => 'nullable|boolean',
            'q'     => 'nullable|string|max:100',
        ]);

        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        $pharmacies = Pharmacie::where('actif', true)
            ->when($data['garde'] ?? false, fn ($q) => $q->where('est_de_garde', true))
            ->when($data['q'] ?? null, fn ($q, $texte) => $q->where(fn ($w) => $w
                ->where('nom', 'like', "%{$texte}%")
                ->orWhere('quartier', 'like', "%{$texte}%")))
            ->get()
            ->map(fn (Pharmacie $p) => [
                'id'          => $p->slug,
                'name'        => $p->nom,
                'status'      => $p->estOuverte() ? 'ouverte' : 'fermée',
                'deGarde'     => $p->est_de_garde,
                'openingTime' => $this->formatHeure($p->horaireDuJour()['ouverture'] ?? null),
                'closingTime' => $this->formatHeure($p->horaireDuJour()['fermeture'] ?? null),
                'distanceKm'  => $p->distanceKm($lat, $lng),
                'telephone'   => $p->telephone,
                'address'     => $p->adresse,
                'quartier'    => $p->quartier,
                'repere'      => $p->repere,
                'latitude'    => $p->latitude,
                'longitude'   => $p->longitude,
            ])
            ->sortBy([
                fn ($a, $b) => ($b['status'] === 'ouverte') <=> ($a['status'] === 'ouverte'),
                fn ($a, $b) => ($a['distanceKm'] ?? INF) <=> ($b['distanceKm'] ?? INF),
                fn ($a, $b) => strcmp($a['name'], $b['name']),
            ])
            ->values();

        return response()->json($pharmacies);
    }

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
            ->with(['stocks' => fn ($s) => $s->whereHas('medicament', fn ($m) => $m->valides()), 'stocks.medicament'])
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
            'openingTime' => $this->formatHeure($pharmacie->horaireDuJour()['ouverture'] ?? null),
            'closingTime' => $this->formatHeure($pharmacie->horaireDuJour()['fermeture'] ?? null),
            'horaires'    => $pharmacie->horairesApi(),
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

    /** "08:00" -> "08h" ; "08:30" -> "08h30" */
    private function formatHeure(?string $heure): ?string
    {
        if (! $heure) {
            return null;
        }
        [$h, $m] = explode(':', $heure);

        return $h . 'h' . ($m !== '00' ? $m : '');
    }
}
