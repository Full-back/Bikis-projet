<?php

namespace App\Http\Controllers;

use App\Models\Ordonnance;
use Illuminate\Http\Request;

/**
 * Historique des ordonnances du client connecté.
 * Chaque requête est limitée à user_id = client connecté :
 * une ordonnance d'un autre compte renvoie 404 (on ne révèle pas qu'elle existe).
 */
class OrdonnanceHistoriqueController extends Controller
{
    private const MAX_PAR_CLIENT = 100;

    /** GET /api/ordonnances */
    public function index(Request $request)
    {
        $ordonnances = Ordonnance::where('user_id', $request->user()->id)
            ->with('reservations:id,ordonnance_id')
            ->latest()
            ->limit(self::MAX_PAR_CLIENT)
            ->get();

        return response()->json($ordonnances->map->versApi()->values());
    }

    /** GET /api/ordonnances/{id} */
    public function show(Request $request, int $id)
    {
        return response()->json($this->trouver($request, $id)->load('reservations:id,ordonnance_id')->versApi());
    }

    /** POST /api/ordonnances  — enregistre les médicaments lus lors d'un scan */
    public function store(Request $request)
    {
        $data = $request->validate([
            'titre'                      => 'nullable|string|max:120',
            'medecin'                    => 'nullable|string|max:120',
            'medicaments'                => 'required|array|min:1|max:20',
            'medicaments.*.nom'          => 'required|string|max:150',
            'medicaments.*.dosage'       => 'nullable|string|max:60',
            'medicaments.*.quantite'     => 'nullable|integer|min:1|max:10',
            'medicaments.*.posologie'    => 'nullable|string|max:200',
            'medicaments.*.medicamentId' => 'nullable|string|max:100',
        ]);

        // On garde seulement les champs attendus (rien d'autre ne part en base)
        $medicaments = collect($data['medicaments'])->map(fn ($m) => [
            'nom'          => trim($m['nom']),
            'dosage'       => $m['dosage'] ?? null,
            'quantite'     => $m['quantite'] ?? 1,
            'posologie'    => $m['posologie'] ?? null,
            'medicamentId' => $m['medicamentId'] ?? null,
        ])->values()->all();

        $ordonnance = Ordonnance::create([
            'user_id'     => $request->user()->id,
            'titre'       => $data['titre'] ?? null,
            'medecin'     => $data['medecin'] ?? null,
            'statut'      => 'en_cours',
            'medicaments' => $medicaments,
        ]);

        // Limite par compte : on supprime les plus anciennes au-delà de 100
        $aGarder = Ordonnance::where('user_id', $request->user()->id)->latest()->limit(self::MAX_PAR_CLIENT)->pluck('id');
        Ordonnance::where('user_id', $request->user()->id)->whereNotIn('id', $aGarder)->delete();

        return response()->json($ordonnance->versApi(), 201);
    }

    /** PATCH /api/ordonnances/{id}  — marquer "terminée" / "en cours" */
    public function update(Request $request, int $id)
    {
        $data = $request->validate(['statut' => 'required|in:en_cours,terminee']);
        $ordonnance = $this->trouver($request, $id);
        $ordonnance->update(['statut' => $data['statut']]);

        return response()->json($ordonnance->load('reservations:id,ordonnance_id')->versApi());
    }

    /** DELETE /api/ordonnances/{id} */
    public function destroy(Request $request, int $id)
    {
        $this->trouver($request, $id)->delete(); // les réservations liées gardent leur historique (ordonnance_id -> null)

        return response()->noContent();
    }

    private function trouver(Request $request, int $id): Ordonnance
    {
        return Ordonnance::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
    }
}
