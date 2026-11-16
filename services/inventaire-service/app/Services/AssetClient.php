<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Client du patrimoine-service.
 *
 * Résout un bien par QR code / référence / uuid via
 * GET {PATRIMOINE_SERVICE_URL}/api/assets/lookup/{code} en transmettant
 * le Bearer token de l'utilisateur. Cache 30 s.
 */
class AssetClient
{
    /**
     * Recherche un bien par code scanné (qr_code, référence ou n° série).
     *
     * @return array{status: 'ok'|'not_found'|'unavailable', asset: ?array}
     */
    public function lookup(string $bearerToken, string $code): array
    {
        $cacheKey = 'patrimoine_lookup:'.hash('sha256', $bearerToken.$code);

        return Cache::remember($cacheKey, 30, function () use ($bearerToken, $code) {
            try {
                $response = Http::withToken($bearerToken)
                    ->acceptJson()
                    ->timeout(5)
                    ->retry(1, 200)
                    ->get(
                        rtrim(config('services.patrimoine.url'), '/')
                        .'/api/assets/lookup/'.rawurlencode($code)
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
                            'assigned_service' => $asset['assigned_service'] ?? null,
                            'location' => $asset['location'] ?? null,
                        ]]
                        : ['status' => 'not_found', 'asset' => null];
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return ['status' => 'unavailable', 'asset' => null];
        });
    }

    /**
     * Vérifie qu'un bien existe (par uuid) — utilisé à l'ajout en campagne.
     */
    public function exists(string $bearerToken, string $assetUuid): array
    {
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
                        'assigned_service' => $asset['assigned_service'] ?? null,
                    ]]
                    : ['status' => 'not_found', 'asset' => null];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['status' => 'unavailable', 'asset' => null];
    }
}
