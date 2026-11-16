<?php

namespace App\Http\Middleware;

use App\Models\ServiceUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie le token Sanctum auprès de l'auth-service.
 *
 * Appelle GET {AUTH_SERVICE_URL}/api/auth/me avec le Bearer token reçu.
 * Si valide, construit un ServiceUser local et l'injecte pour que
 * $request->user() et les policies fonctionnent.
 *
 * Résultat mis en cache 60 s par hash de token (connexions faibles).
 */
class VerifyServiceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Token manquant.'], 401);
        }

        $cacheKey = 'auth_user:'.hash('sha256', $token);

        $userData = Cache::remember($cacheKey, 60, function () use ($token) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(1, 200)
                    ->get(rtrim(config('services.auth.url'), '/').'/api/auth/me');

                if ($response->successful()) {
                    return $response->json('user');
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return null;
        });

        if (! $userData) {
            return response()->json([
                'message' => 'Token invalide ou service d\'authentification injoignable.',
            ], 401);
        }

        $user = new ServiceUser($userData);
        $request->setUserResolver(fn () => $user);
        auth()->setUser($user);

        return $next($request);
    }
}
