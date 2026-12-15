<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Medicament;
use App\Models\MedicamentAlias;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Médicaments proposés par les pharmacies (import Excel), en attente de validation
 * (autorisation "medicaments"). Valider = visible des clients. Fusionner = c'était
 * un médicament déjà connu (doublon, faute de frappe). Refuser = supprimé avec ses stocks.
 */
class MedicamentController extends Controller
{
    /** GET /api/admin/medicaments?q=&page= : propositions en attente */
    public function index(Request $request)
    {
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;

        $page = Medicament::where('valide', false)
            ->when($q, fn ($m, $t) => $m->where(fn ($w) => $w->where('nom', 'like', "%{$t}%")->orWhere('code_barre', $t)))
            ->with('proposePar:id,nom')
            ->withCount('stocks')
            ->orderBy('nom')
            ->paginate(50);

        return response()->json([
            'medicaments' => collect($page->items())->map(fn (Medicament $m) => [
                'id'          => $m->id,
                'nom'         => $m->nom,
                'dci'         => $m->dci,
                'dosage'      => $m->dosage,
                'forme'       => $m->forme,
                'code'        => $m->code_barre,
                'ordonnance'  => $m->ordonnance_requise,
                'proposePar'  => $m->proposePar?->nom,
                'pharmacies'  => $m->stocks_count,
                'date'        => $m->created_at?->toIso8601String(),
            ])->values(),
            'page'  => $page->currentPage(),
            'pages' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    /** GET /api/admin/medicaments/catalogue?q= : médicaments validés (cible d'une fusion) */
    public function catalogue(Request $request)
    {
        $q = $request->validate(['q' => 'required|string|min:2|max:100'])['q'];

        return response()->json(Medicament::valides()
            ->where(fn ($w) => $w->where('nom', 'like', "%{$q}%")->orWhere('dci', 'like', "%{$q}%")->orWhere('code_barre', $q))
            ->orderBy('nom')->limit(20)->get()
            ->map(fn (Medicament $m) => ['id' => $m->id, 'nom' => $m->nom, 'dosage' => $m->dosage, 'code' => $m->code_barre]));
    }

    /** PUT /api/admin/medicaments/{id} : corriger une proposition avant de la valider */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'nom'        => 'required|string|max:150',
            'dci'        => 'nullable|string|max:150',
            'dosage'     => 'nullable|string|max:60',
            'forme'      => 'nullable|string|max:100',
            'ordonnance' => 'boolean',
        ]);
        $m = $this->enAttente($id);
        $m->fill([
            'nom'                => $data['nom'],
            'dci'                => $data['dci'] ?? '',
            'dosage'             => $data['dosage'] ?? null,
            'forme'              => $data['forme'] ?? null,
            'ordonnance_requise' => $data['ordonnance'] ?? $m->ordonnance_requise,
        ])->save();

        return response()->json(['ok' => true]);
    }

    /** POST /api/admin/medicaments/valider  { ids: [..] } ou { tous: true } : validation en masse */
    public function valider(Request $request)
    {
        $medicaments = $request->boolean('tous')
            ? Medicament::where('valide', false)->get()
            : Medicament::where('valide', false)->whereIn('id', $this->ids($request))->get();

        DB::transaction(function () use ($medicaments) {
            foreach ($medicaments as $m) {
                $m->update(['valide' => true]);
                // Alias pour que la recherche et le scan d'ordonnance le retrouvent
                MedicamentAlias::firstOrCreate(
                    ['medicament_id' => $m->id, 'alias_normalise' => Medicament::normaliser($m->nom)],
                    ['alias' => $m->nom]
                );
            }
        });

        Activite::enregistrer('medicament.valide', null, "{$medicaments->count()} médicament(s) ajouté(s) à la base Bikis",
            ['noms' => $medicaments->pluck('nom')->take(50)->all()]);

        return response()->json(['valides' => $medicaments->count()]);
    }

    /** POST /api/admin/medicaments/{id}/fusionner  { cible: id } : la proposition était un médicament déjà connu */
    public function fusionner(Request $request, int $id)
    {
        $cibleId = $request->validate(['cible' => 'required|integer'])['cible'];
        $m = $this->enAttente($id);
        $cible = Medicament::valides()->find($cibleId);
        if (! $cible) {
            throw ValidationException::withMessages(['cible' => 'Médicament cible introuvable.']);
        }

        DB::transaction(function () use ($m, $cible) {
            foreach (Stock::where('medicament_id', $m->id)->get() as $stock) {
                // Si la pharmacie a déjà ce médicament, on garde sa ligne existante
                $existe = Stock::where('pharmacie_id', $stock->pharmacie_id)->where('medicament_id', $cible->id)->exists();
                $existe ? $stock->delete() : $stock->update(['medicament_id' => $cible->id]);
            }
            if ($m->code_barre && ! $cible->code_barre) {
                $code = $m->code_barre;
                $m->delete();
                $cible->update(['code_barre' => $code]);
            } else {
                $m->delete();
            }
            // Le nom utilisé par la pharmacie devient un alias du médicament
            MedicamentAlias::firstOrCreate(
                ['medicament_id' => $cible->id, 'alias_normalise' => Medicament::normaliser($m->nom)],
                ['alias' => $m->nom]
            );
        });

        Activite::enregistrer('medicament.fusionne', $cible, "« {$m->nom} » rattaché à {$cible->nom}");

        return response()->json(['ok' => true]);
    }

    /** POST /api/admin/medicaments/refuser  { ids: [..] } : supprime les propositions et les stocks liés */
    public function refuser(Request $request)
    {
        $ids = $this->ids($request);
        // Une proposition n'est jamais réservable par un client (cachée) : aucune réservation ne la référence
        $medicaments = Medicament::where('valide', false)->whereIn('id', $ids)->get();
        Medicament::whereIn('id', $medicaments->pluck('id'))->delete(); // stocks et alias supprimés en cascade

        Activite::enregistrer('medicament.refuse', null, "{$medicaments->count()} proposition(s) de médicament refusée(s)",
            ['noms' => $medicaments->pluck('nom')->take(50)->all()]);

        return response()->json(['refuses' => $medicaments->count()]);
    }

    private function ids(Request $request): array
    {
        return $request->validate(['ids' => 'required|array|min:1|max:1000', 'ids.*' => 'integer'])['ids'];
    }

    private function enAttente(int $id): Medicament
    {
        return Medicament::where('valide', false)->findOrFail($id);
    }
}
