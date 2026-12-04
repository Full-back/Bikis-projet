<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laisse passer seulement les comptes pharmaciens rattachés à une pharmacie.
 * À placer APRÈS auth:sanctum.
 */
class EstPharmacien
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->estPharmacien()) {
            return response()->json(['message' => 'Accès réservé aux pharmacies partenaires.'], 403);
        }

        return $next($request);
    }
}
