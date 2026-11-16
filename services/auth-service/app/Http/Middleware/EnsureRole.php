<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie que l'utilisateur authentifié possède au moins un des rôles requis.
 *
 * Usage dans les routes : ->middleware('role:admin') ou ->middleware('role:admin,comptable_matieres')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Non authentifié.',
            ], 401);
        }

        if (! $user->hasAnyRole($roles)) {
            return response()->json([
                'message' => 'Vous n\'avez pas le rôle requis pour cette action.',
                'required_roles' => $roles,
            ], 403);
        }

        return $next($request);
    }
}
