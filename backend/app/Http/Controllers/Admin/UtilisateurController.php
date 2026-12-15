<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Pharmacie;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Gestion des utilisateurs (autorisation "utilisateurs")
 * et de leurs rôles / autorisations (autorisation "roles").
 */
class UtilisateurController extends Controller
{
    /** GET /api/admin/utilisateurs?role=&statut=actif|suspendu&q=&page= */
    public function index(Request $request)
    {
        $data = $request->validate([
            'role'   => ['nullable', Rule::in(array_keys(User::ROLES))],
            'statut' => 'nullable|in:actif,suspendu',
            'q'      => 'nullable|string|max:100',
        ]);

        $page = User::query()
            ->whereNull('supprime_le') // comptes supprimés (anonymisés) : plus listés
            ->when($data['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when(($data['statut'] ?? null) === 'actif', fn ($q) => $q->where('actif', true))
            ->when(($data['statut'] ?? null) === 'suspendu', fn ($q) => $q->where('actif', false))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->with('pharmacie:id,nom')
            ->latest()
            ->paginate(25);

        return response()->json([
            'utilisateurs' => collect($page->items())->map(fn (User $u) => $this->versApi($u))->values(),
            'page'         => $page->currentPage(),
            'pages'        => $page->lastPage(),
            'total'        => $page->total(),
            'compteurs'    => User::whereNull('supprime_le')->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    /** GET /api/admin/utilisateurs/{id} */
    public function show(int $id)
    {
        $user = User::whereNull('supprime_le')->with('pharmacie:id,nom')->withCount('tokens')->findOrFail($id);

        return response()->json($this->versApi($user) + [
            'sessionsOuvertes' => $user->tokens_count,
            'nbReservations'   => \App\Models\Reservation::where('user_id', $id)->count(),
            'activites'        => Activite::where('user_id', $id)->latest('created_at')->limit(20)->get()
                ->map(fn (Activite $a) => ['description' => $a->description, 'action' => $a->action, 'date' => $a->created_at->toIso8601String()]),
        ]);
    }

    /** POST /api/admin/utilisateurs/{id}/suspendre  { motif } — le compte est déconnecté partout */
    public function suspendre(Request $request, int $id)
    {
        $motif = $request->validate(['motif' => 'required|string|min:3|max:255'])['motif'];
        $user = User::whereNull('supprime_le')->findOrFail($id);
        $this->interdireSurSoiMeme($request, $user, 'suspendre votre propre compte');
        $this->protegerSuperAdmin($request, $user);

        $user->forceFill(['actif' => false, 'motif_suspension' => $motif])->save();
        $user->deconnecterPartout();
        Activite::enregistrer('utilisateur.suspendu', $user, "Compte suspendu : {$user->name}", ['motif' => $motif]);

        return response()->json($this->versApi($user->fresh('pharmacie')));
    }

    /** POST /api/admin/utilisateurs/{id}/reactiver */
    public function reactiver(Request $request, int $id)
    {
        $user = User::whereNull('supprime_le')->findOrFail($id);
        $user->forceFill(['actif' => true, 'motif_suspension' => null])->save();
        Activite::enregistrer('utilisateur.reactive', $user, "Compte réactivé : {$user->name}");

        return response()->json($this->versApi($user->fresh('pharmacie')));
    }

    /**
     * DELETE /api/admin/utilisateurs/{id}  { motif, confirmation: "SUPPRIMER" }
     *
     * Le compte est supprimé définitivement de la base, avec ses réservations,
     * ordonnances, appareils et sessions.
     */
    public function supprimer(Request $request, int $id)
    {
        $data = $request->validate([
            'motif'        => 'required|string|min:3|max:255',
            'confirmation' => 'required|in:SUPPRIMER',
        ], ['confirmation.in' => 'Tapez SUPPRIMER pour confirmer.']);

        $user = User::whereNull('supprime_le')->findOrFail($id);
        $this->interdireSurSoiMeme($request, $user, 'supprimer votre propre compte');
        abort_if($user->role === 'admin' && ! $request->user()->estSuperAdmin(), 403, 'Seul un super-administrateur peut supprimer un administrateur.');
        abort_if($user->role === 'pharmacien' && ! $request->user()->aPermission('pharmacies'), 403, 'L’autorisation « Pharmacies » est nécessaire pour supprimer un compte pharmacien.');

        // Dernier super-administrateur : la plateforme ne doit jamais rester sans super-admin
        if ($user->estSuperAdmin() && User::where('role', 'admin')->whereNull('supprime_le')->whereJsonContains('permissions', '*')->count() <= 1) {
            return response()->json(['message' => 'Impossible de supprimer le dernier super-administrateur.'], 422);
        }

        $nom = $user->name;
        DB::transaction(function () use ($user) {
            $user->deconnecterPartout();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Suppression définitive : réservations, ordonnances et abonnements push
            // partent en cascade (clés étrangères cascadeOnDelete).
            $user->delete();
        });

        Activite::enregistrer('utilisateur.supprime', null, "Compte supprimé définitivement : {$nom}", [
            'utilisateur_id' => $id,
            'motif'          => $data['motif'],
        ]);

        return response()->json([
            'message' => "Le compte de {$nom} a été supprimé définitivement.",
        ]);
    }

    /**
     * PUT /api/admin/utilisateurs/{id}/role  (autorisation "roles")
     * { role: client|pharmacien|admin, pharmacie_id?: (si pharmacien), permissions?: [..] (si admin) }
     */
    public function changerRole(Request $request, int $id)
    {
        $data = $request->validate([
            'role'          => ['required', Rule::in(array_keys(User::ROLES))],
            'pharmacie_id'  => 'required_if:role,pharmacien|nullable|integer|exists:pharmacies,id',
            'permissions'   => 'nullable|array',
            'permissions.*' => ['string', Rule::in(array_merge(['*'], array_keys(User::PERMISSIONS)))],
        ]);

        $user = User::whereNull('supprime_le')->findOrFail($id);
        $this->interdireSurSoiMeme($request, $user, 'modifier votre propre rôle');

        // Seul un super-administrateur peut créer ou modifier un super-administrateur
        $acteur = $request->user();
        $veutSuper = in_array('*', $data['permissions'] ?? [], true);
        if (($veutSuper || $user->estSuperAdmin()) && ! $acteur->estSuperAdmin()) {
            return response()->json(['message' => 'Seul un super-administrateur peut gérer un super-administrateur.'], 403);
        }

        // Un administrateur "simple" ne peut pas donner plus de droits qu'il n'en a (sinon "Rôles" = tous les droits)
        if (! $acteur->estSuperAdmin()) {
            if ($user->role === 'admin') {
                return response()->json(['message' => 'Seul un super-administrateur peut modifier un autre administrateur.'], 403);
            }
            $horsDroits = array_diff($data['permissions'] ?? [], $acteur->permissionsEffectives());
            if ($data['role'] === 'admin' && $horsDroits) {
                return response()->json(['message' => 'Vous ne pouvez accorder que les autorisations que vous possédez vous-même.'], 403);
            }
            // Rattacher un compte à une pharmacie donne accès aux patients de cette pharmacie
            if (($data['role'] === 'pharmacien' || $user->role === 'pharmacien') && ! $acteur->aPermission('pharmacies')) {
                return response()->json(['message' => 'L’autorisation « Pharmacies » est nécessaire pour gérer les comptes pharmaciens.'], 403);
            }
        }

        $avant = ['role' => $user->role, 'pharmacie' => $user->pharmacie_id, 'permissions' => $user->permissions];

        $user->role = $data['role'];
        $user->pharmacie_id = $data['role'] === 'pharmacien' ? $data['pharmacie_id'] : null;
        $user->permissions = $data['role'] === 'admin' ? array_values(array_unique($data['permissions'] ?? [])) : null;
        $user->save();

        // Changement de rôle : on force une nouvelle connexion avec les nouveaux droits
        if ($avant['role'] !== $user->role) {
            $user->deconnecterPartout();
        }

        $pharmacie = $user->pharmacie_id ? Pharmacie::find($user->pharmacie_id)?->nom : null;
        Activite::enregistrer('utilisateur.role', $user,
            "Rôle de {$user->name} : " . User::ROLES[$user->role] . ($pharmacie ? " ({$pharmacie})" : ''),
            ['avant' => $avant, 'apres' => ['role' => $user->role, 'pharmacie' => $user->pharmacie_id, 'permissions' => $user->permissions]]);

        return response()->json($this->versApi($user->fresh('pharmacie')));
    }

    /** GET /api/admin/roles — rôles, autorisations et administrateurs (écran "Rôles et autorisations") */
    public function roles()
    {
        return response()->json([
            'roles'       => collect(User::ROLES)->map(fn ($label, $cle) => [
                'cle' => $cle, 'label' => $label, 'total' => User::where('role', $cle)->count(),
                'description' => match ($cle) {
                    'client'     => 'Recherche, réservation, ordonnances et rappels.',
                    'pharmacien' => 'Espace /pro de SA pharmacie : demandes, stocks, officine.',
                    'admin'      => 'Espace /admin, selon les autorisations cochées.',
                },
            ])->values(),
            'permissions' => collect(User::PERMISSIONS)->map(fn ($label, $cle) => ['cle' => $cle, 'label' => $label])->values(),
            'admins'      => User::where('role', 'admin')->orderBy('name')->get()->map(fn (User $u) => $this->versApi($u)),
        ]);
    }

    // ---------------------------------------------------------------------

    private function interdireSurSoiMeme(Request $request, User $user, string $action): void
    {
        abort_if($request->user()->id === $user->id, 422, "Vous ne pouvez pas {$action}.");
    }

    private function protegerSuperAdmin(Request $request, User $user): void
    {
        abort_if($user->role === 'admin' && ! $request->user()->estSuperAdmin(), 403, 'Seul un super-administrateur peut suspendre un administrateur.');
    }

    private function versApi(User $u): array
    {
        return [
            'id'                => $u->id,
            'nom'               => $u->name,
            'email'             => $u->email,
            'telephone'         => $u->phone,
            'role'              => $u->role,
            'pharmacie'         => $u->pharmacie ? ['id' => $u->pharmacie->id, 'nom' => $u->pharmacie->nom] : null,
            'permissions'       => $u->role === 'admin' ? ($u->permissions ?? []) : [],
            'superAdmin'        => $u->role === 'admin' && in_array('*', $u->permissions ?? [], true),
            'actif'             => $u->actif,
            'motifSuspension'   => $u->motif_suspension,
            'derniereConnexion' => $u->derniere_connexion?->toIso8601String(),
            'creeLe'            => $u->created_at?->toIso8601String(),
        ];
    }
}
