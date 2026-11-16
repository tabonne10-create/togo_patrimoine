<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie que l'utilisateur authentifié possède au moins une des
 * permissions requises (issues de l'auth-service via /auth/me).
 *
 * Usage : ->middleware('permission:movements.view')
 *         ->middleware('permission:movements.create,movements.validate')
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        $allowed = collect($permissions)->contains(
            fn (string $permission) => $user->hasPermission($permission)
        );

        if (! $allowed) {
            return response()->json([
                'message' => 'Permission insuffisante pour cette action.',
                'required_permissions' => $permissions,
            ], 403);
        }

        return $next($request);
    }
}
