<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laisse passer seulement les comptes pharmaciens actifs, rattachés à une pharmacie ACTIVE.
 * À placer APRÈS auth:sanctum.
 */
class EstPharmacien
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->estPharmacien() || ! $user->actif) {
            return response()->json(['message' => 'Accès réservé aux pharmacies partenaires.'], 403);
        }

        $statut = $user->pharmacie?->statut;
        if ($statut === 'en_attente') {
            return response()->json(['message' => 'Votre pharmacie est en attente de validation par Bikis.', 'code' => 'en_attente'], 403);
        }
        if ($statut !== 'active') {
            return response()->json(['message' => 'Le compte de votre pharmacie est suspendu.', 'code' => 'suspendue'], 403);
        }

        return $next($request);
    }
}
