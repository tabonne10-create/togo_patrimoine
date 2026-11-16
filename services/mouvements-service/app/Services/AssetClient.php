<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Client du patrimoine-service.
 *
 * Vérifie l'existence et l'état d'un bien via
 * GET {PATRIMOINE_SERVICE_URL}/api/assets/{uuid} en transmettant
 * le Bearer token de l'utilisateur (même token Sanctum).
 *
 * Réponses mises en cache 30 s pour limiter les appels réseau.
 */
class AssetClient
{
    /**
     * Recherche un bien auprès du patrimoine-service.
     *
     * @return array{status: 'ok'|'not_found'|'unavailable', asset: ?array}
     */
    public function find(string $bearerToken, string $assetUuid): array
    {
        $cacheKey = 'patrimoine_asset:'.hash('sha256', $bearerToken.$assetUuid);

        return Cache::remember($cacheKey, 30, function () use ($bearerToken, $assetUuid) {
            try {
                $response = Http::withToken($bearerToken)
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(1, 200)
                    ->get(
                        rtrim(config('services.patrimoine.url'), '/')
                        ."/api/assets/{$assetUuid}"
                    );

                if ($response->status() === 404) {
                    return ['status' => 'not_found', 'asset' => null];
                }

                if ($response->successful()) {
                    $asset = $response->json('asset');

                    return $asset
                        ? ['status' => 'ok', 'asset' => [
                            'id' => $asset['id'],
                            'reference' => $asset['reference'] ?? null,
                            'name' => $asset['name'] ?? null,
                            'status' => $asset['status'] ?? null,
                            'region' => $asset['location']['region'] ?? null,
                            'assigned_service' => $asset['assigned_service'] ?? null,
                        ]]
                        : ['status' => 'not_found', 'asset' => null];
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return ['status' => 'unavailable', 'asset' => null];
        });
    }
}
