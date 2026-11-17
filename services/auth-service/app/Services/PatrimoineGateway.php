<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Passerelle serveur-à-serveur vers le patrimoine-service.
 *
 * Le token Sanctum de session n'est utilisé que dans les appels
 * Http:: sortants : il n'apparaît jamais dans le HTML, le JS,
 * les URL ni le navigateur.
 */
class PatrimoineGateway
{
    public function __construct(private SessionTokenService $tokens) {}

    /**
     * GET sur l'API patrimoine. Retourne un tableau normalisé :
     * ['ok' => bool, 'status' => int, 'data' => mixed, 'message' => string]
     */
    public function get(User $user, Request $request, string $path, array $query = []): array
    {
        return $this->call($user, $request, 'get', $path, $query);
    }

    private function call(User $user, Request $request, string $method, string $path, array $params = [], bool $retried = false): array
    {
        $token = $this->tokens->tokenFor($user, $request);

        if (! $token) {
            return $this->error(401, 'Compte désactivé ou session invalide.');
        }

        $url = rtrim((string) config('services.patrimoine.url'), '/').$path;

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config('services.patrimoine.timeout', 5))
                ->{$method}($url, $params);
        } catch (\Throwable $e) {
            report($e);

            return $this->error(0, 'Service patrimoine injoignable.');
        }

        if ($response->status() === 401 && ! $retried) {
            // Jeton rejeté : on oublie le jeton stocké et on réessaie une fois.
            $this->tokens->forget($request);
            return $this->call($user, $request, $method, $path, $params, true);
        }

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'data' => $response->json(), 'message' => ''];
        }

        return $this->error($response->status(), $response->json('message') ?? 'Erreur du service patrimoine.');
    }

    private function error(int $status, string $message): array
    {
        return ['ok' => false, 'status' => $status, 'data' => null, 'message' => $message];
    }
}
