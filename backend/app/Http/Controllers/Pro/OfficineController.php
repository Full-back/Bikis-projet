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
            'est_de_garde'    => 'boolean',
            // 7 jours : [{jour: 1, ouverture: "08:00", fermeture: "20:00"}, ...] — ouverture vide = fermé
            'horaires'             => 'required|array|size:7',
            'horaires.*.jour'      => 'required|integer|between:1,7|distinct',
            'horaires.*.ouverture' => 'nullable|date_format:H:i|required_with:horaires.*.fermeture',
            'horaires.*.fermeture' => 'nullable|date_format:H:i|required_with:horaires.*.ouverture|different:horaires.*.ouverture',
        ], [
            'horaires.*.ouverture.required_with' => 'Indiquez l’heure d’ouverture ET de fermeture pour chaque jour ouvert.',
            'horaires.*.fermeture.required_with' => 'Indiquez l’heure d’ouverture ET de fermeture pour chaque jour ouvert.',
            'horaires.*.fermeture.different'     => 'L’heure de fermeture doit être différente de l’heure d’ouverture.',
        ]);

        $data['horaires'] = collect($data['horaires'])->mapWithKeys(fn ($j) => [
            $j['jour'] => ! empty($j['ouverture']) ? ['ouverture' => $j['ouverture'], 'fermeture' => $j['fermeture']] : null,
        ])->sortKeys()->all();
        // L'ancien horaire unique n'est plus utilisé une fois les horaires par jour enregistrés
        $data['heure_ouverture'] = null;
        $data['heure_fermeture'] = null;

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

    /**
     * GET /api/pro/statistiques?jours=7|30|90
     * Activité de la pharmacie sur la période, comparée à la période précédente de même durée.
     */
    public function statistiques(Request $request)
    {
        $jours = (int) ($request->validate(['jours' => 'nullable|in:7,30,90'])['jours'] ?? 30);
        $pharmacieId = $request->user()->pharmacie_id;
        $debut = today()->subDays($jours - 1);          // aujourd'hui inclus
        $debutPrecedent = $debut->copy()->subDays($jours);

        $reservations = Reservation::where('pharmacie_id', $pharmacieId)
            ->where('created_at', '>=', $debutPrecedent)
            ->with(['lignes', 'historique'])
            ->get();
        [$actuelles, $precedentes] = $reservations->partition(fn (Reservation $r) => $r->created_at->gte($debut));

        // Indicateurs calculés de la même façon pour les deux périodes (pour la comparaison)
        $indicateurs = function ($liste) {
            $recuperees = $liste->where('statut', 'recuperee');
            $repondues = $liste->filter(fn ($r) => $r->historique->whereIn('statut', ['acceptee', 'refusee'])->isNotEmpty());
            $acceptees = $liste->filter(fn ($r) => $r->historique->contains('statut', 'acceptee'));
            // Délai entre la demande et la réponse (acceptée ou refusée), en minutes
            $delais = $repondues->map(fn ($r) => $r->created_at->diffInMinutes($r->historique->whereIn('statut', ['acceptee', 'refusee'])->first()->date))->filter(fn ($m) => $m >= 0);

            return [
                'demandes'       => $liste->count(),
                'chiffreAffaires'=> (int) $recuperees->sum('total'),
                'recuperees'     => $recuperees->count(),
                'panierMoyen'    => $recuperees->count() ? (int) round($recuperees->avg('total')) : 0,
                'tauxAcceptation'=> $repondues->count() ? round($acceptees->count() / $repondues->count() * 100) : null,
                // Parmi les commandes acceptées et terminées, combien ont été retirées
                'tauxRetrait'    => ($fin = $acceptees->whereIn('statut', ['recuperee', 'expiree', 'annulee'])->count()) ? round($recuperees->count() / $fin * 100) : null,
                'delaiReponseMin'=> $delais->count() ? (int) round($delais->median()) : null,
            ];
        };

        // Série jour par jour : demandes reçues et chiffre d'affaires des retraits
        $parJour = collect(range(0, $jours - 1))->map(function ($i) use ($debut, $actuelles) {
            $jour = $debut->copy()->addDays($i);
            $duJour = $actuelles->filter(fn ($r) => $r->created_at->isSameDay($jour));

            return [
                'jour'            => $jour->toDateString(),
                'demandes'        => $duJour->count(),
                'chiffreAffaires' => (int) $duJour->where('statut', 'recuperee')->sum('total'),
            ];
        });

        // Médicaments les plus vendus (réservations retirées)
        $vendus = $actuelles->where('statut', 'recuperee')->flatMap->lignes
            ->groupBy('nom')
            ->map(fn ($l, $nom) => ['nom' => $nom, 'quantite' => (int) $l->sum('quantite'), 'montant' => (int) $l->sum(fn ($x) => $x->quantite * $x->prix_unitaire)])
            ->sortByDesc('quantite')->take(5)->values();

        // Ventes manquées : demandes refusées faute de stock (à commander auprès du grossiste)
        $manques = $actuelles->where('statut', 'refusee')
            // Le motif peut être suivi de précisions : on compare le début du texte
            ->filter(fn ($r) => str_starts_with((string) $r->motif_refus, 'Produit en rupture') || str_starts_with((string) $r->motif_refus, 'Quantité insuffisante'))
            ->flatMap->lignes->groupBy('nom')
            ->map(fn ($l, $nom) => ['nom' => $nom, 'demandes' => $l->count(), 'montantPerdu' => (int) $l->sum(fn ($x) => $x->quantite * $x->prix_unitaire)])
            ->sortByDesc('demandes')->take(5)->values();

        // Heures où arrivent les demandes (pour prévoir le personnel)
        $parHeure = collect(range(0, 23))->map(fn ($h) => ['heure' => $h, 'demandes' => $actuelles->filter(fn ($r) => $r->created_at->hour === $h)->count()]);

        return response()->json([
            'periode'     => ['jours' => $jours, 'depuis' => $debut->toDateString()],
            'actuelle'    => $indicateurs($actuelles),
            'precedente'  => $indicateurs($precedentes),
            'parJour'     => $parJour,
            'parStatut'   => $actuelles->countBy('statut'),
            'plusVendus'  => $vendus,
            'ventesManquees' => $manques,
            'parHeure'    => $parHeure,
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
            'horaires'       => $pharmacie->horairesApi(),
            'heureOuverture' => $pharmacie->heure_ouverture ? substr($pharmacie->heure_ouverture, 0, 5) : null,
            'heureFermeture' => $pharmacie->heure_fermeture ? substr($pharmacie->heure_fermeture, 0, 5) : null,
            'estDeGarde'     => $pharmacie->est_de_garde,
            'ouverte'        => $pharmacie->estOuverte(),
            'actif'          => $pharmacie->actif,
        ];
    }
}
