<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Passerelle serveur-à-serveur vers les microservices métier.
 *
 * Le token Sanctum de session n'est utilisé que dans les appels
 * Http:: sortants : il n'apparaît jamais dans le HTML, le JS,
 * les URL ni le navigateur.
 *
 * Usage : ServiceGateway::for('patrimoine')->get($user, $request, '/api/assets', [...])
 */
class ServiceGateway
{
    public function __construct(
        private SessionTokenService $tokens,
        private string $service,
    ) {}

    public static function for(string $service): self
    {
        return app()->make(self::class, ['service' => $service]);
    }

    /**
     * GET sur l'API du service. Retourne un tableau normalisé :
     * ['ok' => bool, 'status' => int, 'data' => mixed, 'message' => string]
     */
    public function get(User $user, Request $request, string $path, array $query = []): array
    {
        return $this->call($user, $request, 'get', $path, $query);
    }

    /**
     * POST JSON sur l'API du service (même contrat de retour que get()).
     */
    public function post(User $user, Request $request, string $path, array $body = []): array
    {
        return $this->call($user, $request, 'post', $path, $body);
    }

    /**
     * PUT JSON sur l'API du service.
     */
    public function put(User $user, Request $request, string $path, array $body = []): array
    {
        return $this->call($user, $request, 'put', $path, $body);
    }

    /**
     * PATCH JSON sur l'API du service.
     */
    public function patch(User $user, Request $request, string $path, array $body = []): array
    {
        return $this->call($user, $request, 'patch', $path, $body);
    }

    /**
     * DELETE sur l'API du service.
     */
    public function delete(User $user, Request $request, string $path): array
    {
        return $this->call($user, $request, 'delete', $path);
    }

    /**
     * Upload multipart (documents). Le fichier transite par le serveur
     * de la passerelle : il n'apparaît jamais dans une URL publique.
     */
    public function upload(User $user, Request $request, string $path, array $fields, \Illuminate\Http\UploadedFile $file): array
    {
        $token = $this->tokens->tokenFor($user, $request);

        if (! $token) {
            return $this->error(401, 'Compte désactivé ou session invalide.');
        }

        $base = config("services.{$this->service}.url");
        if (! $base) {
            return $this->error(0, 'Service non configuré.');
        }

        $url = rtrim((string) $base, '/').$path;
        $timeout = max((int) config("services.{$this->service}.timeout", 5), 30);

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout($timeout)
                ->attach('file', $file->get(), $file->getClientOriginalName(), [
                    'Content-Type' => $file->getClientMimeType() ?: 'application/octet-stream',
                ])
                ->post($url, $fields);
        } catch (\Throwable $e) {
            report($e);

            return $this->error(0, 'Service métier injoignable.');
        }

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'data' => $response->json(), 'message' => ''];
        }

        return $this->error($response->status(), $response->json('message') ?? 'Erreur du service métier.');
    }

    /**
     * Téléchargement binaire (documents). Retourne la réponse HTTP brute
     * du service pour permettre le streaming ; le jeton reste côté serveur.
     */
    public function download(User $user, Request $request, string $path): ?\Illuminate\Http\Client\Response
    {
        $token = $this->tokens->tokenFor($user, $request);
        $base = config("services.{$this->service}.url");
        if (! $token || ! $base) {
            return null;
        }

        try {
            $response = Http::withToken($token)
                ->timeout((int) config("services.{$this->service}.timeout", 10))
                ->get(rtrim((string) $base, '/').$path);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }

        return $response->successful() ? $response : null;
    }

    private function call(User $user, Request $request, string $method, string $path, array $params = [], bool $retried = false): array
    {
        $token = $this->tokens->tokenFor($user, $request);

        if (! $token) {
            return $this->error(401, 'Compte désactivé ou session invalide.');
        }

        $base = config("services.{$this->service}.url");
        if (! $base) {
            return $this->error(0, 'Service non configuré.');
        }

        $url = rtrim((string) $base, '/').$path;

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config("services.{$this->service}.timeout", 5))
                ->{$method}($url, $params);
        } catch (\Throwable $e) {
            report($e);

            return $this->error(0, 'Service métier injoignable.');
        }

        if ($response->status() === 401 && ! $retried) {
            // Jeton rejeté : on oublie le jeton stocké et on réessaie une fois.
            $this->tokens->forget($request);
            return $this->call($user, $request, $method, $path, $params, true);
        }

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'data' => $response->json(), 'message' => ''];
        }

        return $this->error($response->status(), $response->json('message') ?? 'Erreur du service métier.');
    }

    private function error(int $status, string $message): array
    {
        return ['ok' => false, 'status' => $status, 'data' => null, 'message' => $message];
    }
}
