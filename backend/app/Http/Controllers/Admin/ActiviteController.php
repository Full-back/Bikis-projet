<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use Illuminate\Http\Request;

/** Journal des activités de la plateforme (autorisation "activites") */
class ActiviteController extends Controller
{
    /** Familles d'actions proposées dans le filtre */
    public const CATEGORIES = [
        'connexion'   => 'Connexions',
        'inscription' => 'Inscriptions',
        'reservation' => 'Réservations',
        'pharmacie'   => 'Pharmacies',
        'utilisateur' => 'Utilisateurs',
        'stock'       => 'Stocks',
        'medicament'  => 'Médicaments',
        'parametres'  => 'Paramètres',
    ];

    /** GET /api/admin/activites?categorie=&q=&du=AAAA-MM-JJ&au=AAAA-MM-JJ&page= */
    public function index(Request $request)
    {
        $data = $request->validate([
            'categorie' => 'nullable|in:' . implode(',', array_keys(self::CATEGORIES)),
            'q'         => 'nullable|string|max:100',
            'du'        => 'nullable|date',
            'au'        => 'nullable|date|after_or_equal:du',
        ]);

        $page = Activite::query()
            ->when($data['categorie'] ?? null, fn ($q, $c) => $q->where('action', 'like', "{$c}.%"))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('description', 'like', "%{$t}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%"))))
            ->when($data['du'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($data['au'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->with('user:id,name,role')
            ->latest('created_at')
            ->latest('id')
            ->paginate(40);

        return response()->json([
            'activites'  => collect($page->items())->map(fn (Activite $a) => [
                'id'          => $a->id,
                'action'      => $a->action,
                'description' => $a->description,
                'auteur'      => $a->user ? ['nom' => $a->user->name, 'role' => $a->user->role] : null,
                'details'     => $a->details,
                'ip'          => $a->ip,
                'date'        => $a->created_at->toIso8601String(),
            ])->values(),
            'page'       => $page->currentPage(),
            'pages'      => $page->lastPage(),
            'total'      => $page->total(),
            'categories' => self::CATEGORIES,
        ]);
    }
}
