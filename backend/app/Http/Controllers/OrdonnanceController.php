<?php

namespace App\Http\Controllers;

use App\Models\Medicament;
use App\Models\Parametre;
use App\Models\Pharmacie;
use App\Services\ClaudeReader;
use App\Services\MedicamentMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrdonnanceController extends Controller
{
    /**
     * POST /api/ordonnances/analyser
     * Corps : { "lignes": ["Amoxiciline 500mg", "Dr Malonga", ...] }
     *
     * Rapproche chaque ligne lue par l'OCR d'un médicament de la base.
     * Les lignes sans correspondance (nom du médecin, date...) sont renvoyées à part.
     */
    public function analyser(Request $request, MedicamentMatcher $matcher)
    {
        $data = $request->validate([
            'lignes'   => 'required|array|min:1|max:40',
            'lignes.*' => 'string|max:200',
        ]);

        $reconnus = [];
        $nonReconnus = [];

        foreach ($data['lignes'] as $ligne) {
            $resultat = $matcher->rapprocher($ligne);

            if (! $resultat) {
                $nonReconnus[] = $ligne;
                continue;
            }

            $medicament = $resultat['medicament'];

            // Même médicament lu deux fois : on garde la meilleure lecture
            if (isset($reconnus[$medicament->slug]) && $reconnus[$medicament->slug]['score'] >= $resultat['score']) {
                continue;
            }

            $reconnus[$medicament->slug] = [
                'ligne'       => $ligne,
                'id'          => $medicament->slug,
                'name'        => $medicament->nom,
                'dci'         => $medicament->dci,
                'dosage'      => $medicament->dosage,
                'dosageLu'    => $matcher->extraireDosage($ligne),
                'form'        => $medicament->forme,
                'ordonnance'  => $medicament->ordonnance_requise,
                'confiance'   => $resultat['confiance'],
                'score'       => $resultat['score'],
            ];
        }

        return response()->json([
            'reconnus'     => array_values($reconnus),
            'non_reconnus' => $nonReconnus,
        ]);
    }

    /**
     * POST /api/ordonnances/scan   (utilisateur connecté, multipart/form-data)
     * Champ : image (JPEG / PNG / WebP, 5 Mo max)
     *
     * Claude lit la photo, puis chaque nom lu est rapproché de la base.
     * Même format de réponse que analyser(), avec posologie et durée en plus.
     * L'image n'est pas conservée : on lit le fichier temporaire de l'upload.
     */
    public function scan(Request $request, ClaudeReader $reader, MedicamentMatcher $matcher)
    {
        $request->validate([
            'image' => 'required|file|mimetypes:image/jpeg,image/png,image/webp|max:5120',
        ]);

        // Pas de clé API Anthropic valide configurée : on ne tente même pas l'appel.
        // Le frontend bascule alors sur la lecture gratuite (Tesseract).
        // Idem si l'administrateur a désactivé la lecture IA dans les paramètres.
        if (! Parametre::get('scan_ia_actif') || ! str_starts_with((string) config('services.anthropic.key'), 'sk-ant-')) {
            return response()->json([
                'code'    => 'ia_indisponible',
                'message' => 'Lecture par IA non configurée.',
            ], 503);
        }

        // Plafond quotidien GLOBAL (tous comptes confondus) : créer beaucoup de comptes
        // ne permet pas de faire exploser la facture de l'API. Au-delà : lecture gratuite.
        $cle = 'scan_ia_compteur_' . now()->format('Y-m-d');
        Cache::add($cle, 0, now()->endOfDay());
        if (Cache::increment($cle) > (int) Parametre::get('scan_ia_plafond_jour')) {
            return response()->json([
                'code'    => 'ia_indisponible',
                'message' => 'Quota de lecture IA du jour atteint.',
            ], 503);
        }

        $fichier = $request->file('image');

        try {
            $lecture = $reader->read($fichier->getRealPath(), $fichier->getMimeType());
        } catch (\Throwable $e) {
            Log::warning('Scan ordonnance Claude échoué', ['erreur' => $e->getMessage()]);

            return response()->json([
                'code'    => 'ia_indisponible',
                'message' => 'La lecture automatique est indisponible. Réessayez ou saisissez les médicaments.',
            ], 503);
        }

        if (! ($lecture['ordonnance'] ?? false)) {
            return response()->json([
                'ordonnance'   => false,
                'reconnus'     => [],
                'non_reconnus' => [],
            ]);
        }

        $reconnus = [];
        $nonReconnus = [];

        foreach ($lecture['medicaments'] ?? [] as $lu) {
            $texte = trim(($lu['nom'] ?? '') . ' ' . ($lu['dosage'] ?? ''));
            if ($texte === '') {
                continue;
            }

            $resultat = $matcher->rapprocher($texte);
            if (! $resultat) {
                $nonReconnus[] = $texte;
                continue;
            }

            $medicament = $resultat['medicament'];
            // Confiance finale = la plus faible des deux (lecture Claude / rapprochement base)
            $confiance = ($lu['confiance'] ?? 'faible') === 'haute' ? $resultat['confiance'] : 'moyenne';

            if (isset($reconnus[$medicament->slug])) {
                continue; // même médicament écrit deux fois
            }

            $reconnus[$medicament->slug] = [
                'ligne'      => $texte,
                'id'         => $medicament->slug,
                'name'       => $medicament->nom,
                'dci'        => $medicament->dci,
                'dosage'     => $medicament->dosage,
                'dosageLu'   => $lu['dosage'] ?? null,
                'form'       => $medicament->forme,
                'ordonnance' => $medicament->ordonnance_requise,
                'quantite'   => $lu['quantite'] ?? null,
                'posologie'  => $lu['posologie'] ?? null,
                'duree'      => $lu['duree'] ?? null,
                'confiance'  => $confiance,
                'score'      => $resultat['score'],
            ];
        }

        return response()->json([
            'ordonnance'   => true,
            'reconnus'     => array_values($reconnus),
            'non_reconnus' => $nonReconnus,
        ]);
    }

    /**
     * POST /api/ordonnances/disponibilites
     * Corps : { "medicaments": ["amoxicilline", "paracetamol"], "lat": -4.26, "lng": 15.24 }
     *
     * Pour chaque pharmacie : combien de médicaments de la liste elle a (3/3, 2/3...),
     * le détail et le total. Tri : celles qui ont TOUT d'abord, puis le plus
     * de médicaments, puis la plus proche.
     */
    public function disponibilites(Request $request)
    {
        $data = $request->validate([
            'medicaments'   => 'required|array|min:1|max:20',
            'medicaments.*' => 'string|max:100|distinct',
            'lat'           => 'nullable|numeric|between:-90,90',
            'lng'           => 'nullable|numeric|between:-180,180',
        ]);

        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        $medicaments = Medicament::valides()->whereIn('slug', $data['medicaments'])->get()->keyBy('id');
        $total = count($data['medicaments']);

        $pharmacies = Pharmacie::where('actif', true)
            ->with(['stocks' => fn ($q) => $q->whereIn('medicament_id', $medicaments->keys())])
            ->get()
            ->map(function (Pharmacie $pharmacie) use ($medicaments, $total, $lat, $lng) {
                $disponibles = $pharmacie->stocks->where('statut', '!=', 'rupture');

                return [
                    'id'          => $pharmacie->slug,
                    'name'        => $pharmacie->nom,
                    'status'      => $pharmacie->estOuverte() ? 'ouverte' : 'fermée',
                    'deGarde'     => $pharmacie->est_de_garde,
                    'distanceKm'  => $pharmacie->distanceKm($lat, $lng),
                    'telephone'   => $pharmacie->telephone,
                    'quartier'    => $pharmacie->quartier,
                    'disponibles' => $disponibles->count(),
                    'total'       => $total,
                    'prixTotal'   => $disponibles->sum('prix_unitaire'),
                    'medicines'   => $disponibles->map(fn ($stock) => [
                        'id'           => $medicaments[$stock->medicament_id]->slug,
                        'name'         => $medicaments[$stock->medicament_id]->nom,
                        'stock'        => $stock->statut,
                        'prixUnitaire' => $stock->prix_unitaire,
                    ])->values(),
                ];
            })
            // On n'affiche pas les pharmacies qui n'ont aucun médicament de la liste
            ->filter(fn ($p) => $p['disponibles'] > 0)
            ->sortBy([
                fn ($a, $b) => $b['disponibles'] <=> $a['disponibles'],
                fn ($a, $b) => ($a['distanceKm'] ?? INF) <=> ($b['distanceKm'] ?? INF),
            ])
            ->values();

        return response()->json([
            'total'      => $total,
            'pharmacies' => $pharmacies,
        ]);
    }
}
