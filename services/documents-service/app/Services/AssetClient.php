<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Client du patrimoine-service : vérifie qu'un bien existe
 * et récupère sa région (pour le filtrage du responsable régional).
 */
class AssetClient
{
    /**
     * @return array{status: 'ok'|'not_found'|'unavailable', asset: ?array}
     */
    public function get(string $bearerToken, string $assetUuid): array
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
                        'region' => $asset['location']['region'] ?? null,
                    ]]
                    : ['status' => 'not_found', 'asset' => null];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['status' => 'unavailable', 'asset' => null];
    }
}
