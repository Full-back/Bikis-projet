<?php

namespace App\Http\Controllers\Pro;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Medicament;
use App\Models\Stock;
use Illuminate\Http\Request;
use App\Services\ImportStocks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Catalogue et stocks de la pharmacie connectée.
 * Le catalogue = les médicaments de la base Bikis que la pharmacie propose (une ligne de stock chacun).
 */
class StockController extends Controller
{
    /** GET /api/pro/stocks?q=&statut=ok|limite|rupture */
    public function index(Request $request)
    {
        $data = $request->validate([
            'q'      => 'nullable|string|max:100',
            'statut' => 'nullable|in:ok,limite,rupture',
        ]);

        $stocks = Stock::where('pharmacie_id', $request->user()->pharmacie_id)
            ->when($data['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            // where(fn) regroupe les OR entre parenthèses : sinon ils échapperaient au filtre pharmacie
            ->when($data['q'] ?? null, fn ($q, $texte) => $q->whereHas('medicament', fn ($m) => $m->where(fn ($w) => $w
                ->where('nom', 'like', "%{$texte}%")
                ->orWhere('dci', 'like', "%{$texte}%")
                ->orWhere('code_barre', $texte))))
            ->with('medicament')
            ->get()
            ->sortBy(fn (Stock $s) => [array_search($s->statut, ['rupture', 'limite', 'ok']), $s->medicament->nom])
            ->values();

        return response()->json($stocks->map(fn (Stock $s) => $this->versApi($s))->values());
    }

    /**
     * GET /api/pro/catalogue?q=  — médicaments de la base Bikis PAS ENCORE proposés par la pharmacie
     * (pour les ajouter à son catalogue).
     */
    public function catalogue(Request $request)
    {
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $dejaProposes = Stock::where('pharmacie_id', $request->user()->pharmacie_id)->pluck('medicament_id');

        // Catalogue validé + les propositions de cette pharmacie encore en attente
        $medicaments = Medicament::whereNotIn('id', $dejaProposes)
            ->where(fn ($v) => $v->where('valide', true)->orWhere('propose_par', $request->user()->pharmacie_id))
            ->when($q, fn ($query) => $query->where(fn ($m) => $m
                ->where('nom', 'like', "%{$q}%")
                ->orWhere('dci', 'like', "%{$q}%")
                ->orWhere('code_barre', $q)))
            ->orderBy('nom')
            ->limit(30)
            ->get();

        return response()->json($medicaments->map(fn (Medicament $m) => [
            'id'         => $m->slug,
            'nom'        => $m->nom,
            'dci'        => $m->dci,
            'dosage'     => $m->dosage,
            'forme'      => $m->forme,
            'code'       => $m->code_barre,
            'ordonnance' => $m->ordonnance_requise,
        ])->values());
    }

    /** POST /api/pro/stocks  { medicament: "paracetamol", prix_unitaire: 1500, quantite: 20 } */
    public function store(Request $request)
    {
        $data = $request->validate([
            'medicament'    => 'required|string|max:100',
            'prix_unitaire' => 'required|integer|min:1|max:10000000',
            'quantite'      => 'required|integer|min:0|max:100000',
        ]);

        $medicament = Medicament::where('slug', $data['medicament'])->first();
        if (! $medicament) {
            throw ValidationException::withMessages(['medicament' => 'Médicament introuvable dans la base Bikis.']);
        }

        $pharmacieId = $request->user()->pharmacie_id;
        if (Stock::where('pharmacie_id', $pharmacieId)->where('medicament_id', $medicament->id)->exists()) {
            throw ValidationException::withMessages(['medicament' => 'Ce médicament est déjà dans votre catalogue.']);
        }

        $stock = Stock::create([
            'pharmacie_id'  => $pharmacieId,
            'medicament_id' => $medicament->id,
            'prix_unitaire' => $data['prix_unitaire'],
            'quantite'      => $data['quantite'],
            'statut'        => Stock::statutPour($data['quantite']),
        ]);

        Activite::enregistrer('stock.ajoute', $stock->pharmacie, "{$medicament->nom} ajouté au catalogue de {$stock->pharmacie->nom}",
            ['prix' => $stock->prix_unitaire, 'quantite' => $stock->quantite]);

        return response()->json($this->versApi($stock->load('medicament')), 201);
    }

    /** PATCH /api/pro/stocks/{id}  { prix_unitaire?, quantite? } */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'prix_unitaire' => 'sometimes|integer|min:1|max:10000000',
            'quantite'      => 'sometimes|integer|min:0|max:100000',
        ]);

        $stock = $this->trouver($request, $id);
        $stock->fill($data);
        $stock->statut = Stock::statutPour($stock->quantite);
        $stock->save();

        return response()->json($this->versApi($stock->load('medicament')));
    }

    /**
     * PATCH /api/pro/stocks  { stocks: [{ id: 12, quantite: 30, prix_unitaire?: 1500 }, ...] }
     * Mise à jour rapide de plusieurs lignes en une fois (tout ou rien).
     */
    public function majGroupee(Request $request)
    {
        $data = $request->validate([
            'stocks'                 => 'required|array|min:1|max:500',
            'stocks.*.id'            => 'required|integer|distinct',
            'stocks.*.quantite'      => 'sometimes|integer|min:0|max:100000',
            'stocks.*.prix_unitaire' => 'sometimes|integer|min:1|max:10000000',
        ]);

        $pharmacieId = $request->user()->pharmacie_id;
        $lignes = collect($data['stocks'])->keyBy('id');
        // Uniquement les stocks de CETTE pharmacie : un id d'une autre pharmacie est refusé
        $stocks = Stock::where('pharmacie_id', $pharmacieId)->whereIn('id', $lignes->keys())->with('medicament')->get();
        if ($stocks->count() !== $lignes->count()) {
            throw ValidationException::withMessages(['stocks' => 'Certaines lignes n’appartiennent pas à votre catalogue. Actualisez la page.']);
        }

        DB::transaction(function () use ($stocks, $lignes) {
            foreach ($stocks as $stock) {
                $stock->fill(collect($lignes[$stock->id])->only(['quantite', 'prix_unitaire'])->all());
                $stock->statut = Stock::statutPour($stock->quantite);
                $stock->save();
            }
        });

        return response()->json($stocks->map(fn (Stock $s) => $this->versApi($s))->values());
    }

    /**
     * POST /api/pro/stocks/import  (multipart : fichier, appliquer=0|1, absents_en_rupture=0|1)
     * appliquer=0 : aperçu seulement. appliquer=1 : enregistre (même fichier renvoyé, tout ou rien).
     */
    public function import(Request $request, ImportStocks $import)
    {
        $data = $request->validate([
            'fichier'            => 'required|file|max:5120|mimes:xlsx,csv,txt,ods',
            'appliquer'          => 'boolean',
            'absents_en_rupture' => 'boolean',
        ], ['fichier.mimes' => 'Format non pris en charge : utilisez un fichier Excel (.xlsx), .csv ou .ods.', 'fichier.max' => 'Fichier trop lourd (5 Mo maximum).']);

        $pharmacie = $request->user()->pharmacie;
        $analyse = $import->analyser($request->file('fichier'), $pharmacie->id);

        if (! ($data['appliquer'] ?? false)) {
            return response()->json($analyse);
        }

        $aAppliquer = collect($analyse['lignes'])->whereIn('type', ['maj', 'ajout', 'nouveau']);
        $absentsEnRupture = (bool) ($data['absents_en_rupture'] ?? false);
        $mises = 0;
        $presents = collect($analyse['lignes'])->pluck('medicamentId')->filter()->all();

        DB::transaction(function () use ($aAppliquer, $pharmacie, $absentsEnRupture, &$mises, &$presents) {
            foreach ($aAppliquer as $l) {
                if ($l['type'] === 'nouveau') {
                    // Proposé à la base Bikis : caché aux clients jusqu'à la validation par un administrateur
                    $medicament = Medicament::create([
                        'slug'        => Medicament::slugUnique(trim("{$l['nom']} {$l['dosage']}")),
                        'code_barre'  => $l['code'] !== '' ? $l['code'] : null,
                        'nom'         => $l['nom'],
                        'dci'         => '',
                        'dosage'      => $l['dosage'],
                        'valide'      => false,
                        'propose_par' => $pharmacie->id,
                    ]);
                    $l['type'] = 'ajout';
                    $l['medicamentId'] = $presents[] = $medicament->id;
                }

                $stock = $l['type'] === 'maj'
                    ? Stock::where('pharmacie_id', $pharmacie->id)->lockForUpdate()->findOrFail($l['stockId'])
                    : new Stock(['pharmacie_id' => $pharmacie->id, 'medicament_id' => $l['medicamentId']]);
                $stock->quantite = $l['quantite'];
                if ($l['prix'] !== null) {
                    $stock->prix_unitaire = $l['prix'];
                }
                $stock->statut = Stock::statutPour($stock->quantite);
                $stock->save();
                $mises++;
            }

            // Option : ce qui n'est plus dans le fichier n'est plus en stock
            if ($absentsEnRupture) {
                $mises += Stock::where('pharmacie_id', $pharmacie->id)->whereNotIn('medicament_id', $presents)
                    ->where('quantite', '>', 0)->update(['quantite' => 0, 'statut' => 'rupture', 'updated_at' => now()]);
            }
        });

        Activite::enregistrer('stock.import', $pharmacie, "Import de stock de {$pharmacie->nom} : {$mises} ligne(s) modifiée(s)",
            $analyse['resume'] + ['fichier' => $request->file('fichier')->getClientOriginalName(), 'absents_en_rupture' => $absentsEnRupture]);

        return response()->json(['enregistrees' => $mises, 'resume' => $analyse['resume']]);
    }

    /** GET /api/pro/stocks/export : le catalogue actuel en Excel (sert aussi de modèle à remplir) */
    public function export(Request $request)
    {
        $pharmacie = $request->user()->pharmacie;
        $stocks = Stock::where('pharmacie_id', $pharmacie->id)->with('medicament')->get()->sortBy('medicament.nom');

        $chemin = storage_path('app/export-' . Str::random(16) . '.xlsx'); // supprimé après l'envoi
        $writer = new \OpenSpout\Writer\XLSX\Writer();
        $writer->openToFile($chemin);
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['Code-barres', 'Médicament', 'Dosage', 'Quantité', 'Prix unitaire'], (new \OpenSpout\Common\Entity\Style\Style())->setFontBold()));
        foreach ($stocks as $s) {
            // Code-barres en texte : sinon Excel l'affiche en 1,23E+12
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([(string) $s->medicament->code_barre, $s->medicament->nom, (string) $s->medicament->dosage, $s->quantite, $s->prix_unitaire]));
        }
        $writer->close();

        $nom = 'stock-' . Str::slug($pharmacie->nom) . '-' . now()->format('Y-m-d') . '.xlsx';

        return response()->download($chemin, $nom)->deleteFileAfterSend();
    }

    /** DELETE /api/pro/stocks/{id} — retire le médicament du catalogue */
    public function destroy(Request $request, int $id)
    {
        $stock = $this->trouver($request, $id)->load(['medicament', 'pharmacie']);
        $stock->delete();
        Activite::enregistrer('stock.retire', $stock->pharmacie, "{$stock->medicament->nom} retiré du catalogue de {$stock->pharmacie->nom}");

        return response()->noContent();
    }

    private function trouver(Request $request, int $id): Stock
    {
        return Stock::where('id', $id)->where('pharmacie_id', $request->user()->pharmacie_id)->firstOrFail();
    }

    private function versApi(Stock $stock): array
    {
        $m = $stock->medicament;

        return [
            'id'           => $stock->id,
            'medicament'   => [
                'id'         => $m->slug,
                'nom'        => $m->nom,
                'dci'        => $m->dci,
                'dosage'     => $m->dosage,
                'forme'      => $m->forme,
                'code'       => $m->code_barre,
                'ordonnance' => $m->ordonnance_requise,
                'valide'     => $m->valide,
            ],
            'prixUnitaire' => $stock->prix_unitaire,
            'quantite'     => $stock->quantite,
            'statut'       => $stock->statut,
            'misAJour'     => $stock->updated_at?->toIso8601String(),
        ];
    }
}
