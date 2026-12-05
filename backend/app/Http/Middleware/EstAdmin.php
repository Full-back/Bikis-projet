<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes /api/admin/* : administrateurs actifs uniquement.
 * Avec un paramètre, vérifie aussi l'autorisation : ->middleware('admin:pharmacies')
 */
class EstAdmin
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->estAdmin()) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }
        if ($permission && ! $user->aPermission($permission)) {
            return response()->json(['message' => 'Vous n’avez pas l’autorisation pour cette action.'], 403);
        }

        return $next($request);
    }
}
