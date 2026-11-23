<?php

namespace App\Services;

use App\Models\InventoryCampaign;
use App\Models\InventoryDiscrepancy;
use App\Models\InventoryItem;
use App\Models\InventoryScan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Logique métier des scans et de la clôture de campagne.
 *
 * Partagée entre le scan en direct (live) et la synchronisation
 * hors ligne (batch) — mêmes règles, idempotence via client_ref.
 */
class ScanService
{
    public function __construct(private AssetClient $assets) {}

    /**
     * Traite un scan (unitaire ou élément d'un batch hors ligne).
     *
     * @param  array  $data  campaign_id, code (qr/référence/série/uuid),
     *                       scanned_at, latitude, longitude, device_id,
     *                       client_ref, notes, source
     * @return array{scan: InventoryScan, result: string, item: ?InventoryItem, discrepancy: ?InventoryDiscrepancy, duplicate: bool}
     */
    public function processScan(string $bearerToken, array $data, object $user): array
    {
        // Idempotence : un client_ref déjà synchronisé est ignoré
        if (! empty($data['client_ref'])) {
            $existing = InventoryScan::where('client_ref', $data['client_ref'])->first();
            if ($existing) {
                return [
                    'scan' => $existing,
                    'result' => $existing->result,
                    'item' => null,
                    'discrepancy' => null,
                    'duplicate' => true,
                ];
            }
        }

        $campaign = InventoryCampaign::findOrFail($data['campaign_id']);

        if (! $campaign->isOpen()) {
            throw new HttpException(422, 'La campagne n\'est pas en cours : scans impossibles.');
        }

        // Horodatage terrain : ni dans le futur (tolérance 10 min pour
        // la dérive d'horloge des appareils), ni avant l'ouverture de
        // la campagne. S'applique au live comme au rejeu hors ligne.
        if (! empty($data['scanned_at'])) {
            $scannedAt = \Illuminate\Support\Carbon::parse($data['scanned_at']);

            if ($scannedAt->gt(now()->addMinutes(10))) {
                throw new HttpException(422, 'Horodatage du scan dans le futur.');
            }
            if ($campaign->created_at && $scannedAt->lt($campaign->created_at)) {
                throw new HttpException(422, 'Horodatage antérieur à l\'ouverture de la campagne.');
            }
        }

        // Résolution du code scanné auprès du patrimoine-service
        $code = $data['code'] ?? null;
        $asset = null;
        $result = InventoryScan::RESULT_INCONNU;

        if ($code) {
            $lookup = $this->resolveCode($bearerToken, $code);
            if ($lookup['status'] === 'ok') {
                $asset = $lookup['asset'];
                $result = InventoryScan::RESULT_TROUVE;
            } elseif ($lookup['status'] === 'unavailable') {
                throw new HttpException(503, 'Patrimoine-service injoignable : synchronisation impossible.');
            }
            // not_found → result reste 'inconnu'
        }

        try {
            return $this->persistScan($campaign, $data, $user, $code, $asset, $result);
        } catch (\Illuminate\Database\QueryException $e) {
            // Course rare : deux rejeux concurrents, même client_ref.
            // La contrainte unique a bloqué le second insert → doublon.
            if (! empty($data['client_ref'])
                && (($e->errorInfo[1] ?? null) === '23505' || $e->getCode() === '23505'
                    || str_contains($e->getMessage(), 'duplicate key'))) {
                $existing = InventoryScan::where('client_ref', $data['client_ref'])->first();
                if ($existing) {
                    return [
                        'scan' => $existing,
                        'result' => $existing->result,
                        'item' => null,
                        'discrepancy' => null,
                        'duplicate' => true,
                    ];
                }
            }
            throw $e;
        }
    }

    /**
     * Persiste le scan et ses effets de bord (item, écart) en transaction.
     */
    private function persistScan(InventoryCampaign $campaign, array $data, object $user, ?string $code, ?array $asset, string $result): array
    {
        return DB::transaction(function () use ($campaign, $data, $user, $code, $asset, $result) {
            $item = null;
            $discrepancy = null;
            $isDuplicate = false;

            if ($asset) {
                $item = InventoryItem::where('campaign_id', $campaign->id)
                    ->where('asset_uuid', $asset['id'])
                    ->first();

                if ($item) {
                    if ($item->status === InventoryItem::STATUS_EN_ATTENTE) {
                        $item->update([
                            'status' => InventoryItem::STATUS_PRESENT,
                            'scanned_at' => $data['scanned_at'] ?? now(),
                            'scanned_by' => $user->id ?? null,
                            'scanned_by_name' => $user->fullName() ?? null,
                            'latitude' => $data['latitude'] ?? null,
                            'longitude' => $data['longitude'] ?? null,
                            'notes' => $data['notes'] ?? $item->notes,
                        ]);
                    } else {
                        // Déjà scanné : doublon tracé mais pas bloquant
                        $isDuplicate = true;
                    }
                } else {
                    // Bien scanné mais absent de la campagne → écart
                    $discrepancy = InventoryDiscrepancy::create([
                        'campaign_id' => $campaign->id,
                        'asset_uuid' => $asset['id'],
                        'type' => InventoryDiscrepancy::TYPE_HORS_CAMPAGNE,
                        'description' => "Bien {$asset['reference']} ({$asset['name']}) scanné mais non inclus dans la campagne.",
                        'status' => InventoryDiscrepancy::STATUS_OUVERT,
                        'reported_by' => $user->id ?? null,
                        'reported_by_name' => $user->fullName() ?? null,
                    ]);
                }
            }

            $scan = InventoryScan::create([
                'campaign_id' => $campaign->id,
                'client_ref' => $data['client_ref'] ?? null,
                'asset_uuid' => $asset['id'] ?? null,
                'qr_code' => $code,
                'result' => $result,
                'scanned_at' => $data['scanned_at'] ?? now(),
                'synced_at' => now(),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'scanned_by' => $user->id ?? null,
                'scanned_by_name' => $user->fullName() ?? null,
                'device_id' => $data['device_id'] ?? null,
                'source' => $data['source'] ?? InventoryScan::SOURCE_LIVE,
                'notes' => $data['notes'] ?? null,
            ]);

            return [
                'scan' => $scan,
                'result' => $result,
                'item' => $item,
                'discrepancy' => $discrepancy,
                'duplicate' => $isDuplicate,
            ];
        });
    }

    /**
     * Clôture une campagne : passe en 'terminee' et génère les écarts
     * 'manquant' pour les biens jamais scannés.
     */
    public function closeCampaign(InventoryCampaign $campaign, object $user): InventoryCampaign
    {
        if ($campaign->status === InventoryCampaign::STATUS_CLOTUREE) {
            throw new HttpException(422, 'Campagne déjà clôturée.');
        }

        return DB::transaction(function () use ($campaign, $user) {
            // Écarts automatiques pour les biens non trouvés
            $missing = InventoryItem::where('campaign_id', $campaign->id)
                ->where('status', InventoryItem::STATUS_EN_ATTENTE)
                ->get();

            foreach ($missing as $item) {
                InventoryDiscrepancy::firstOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'inventory_item_id' => $item->id,
                        'type' => InventoryDiscrepancy::TYPE_MANQUANT,
                    ],
                    [
                        'asset_uuid' => $item->asset_uuid,
                        'description' => "Bien {$item->asset_reference} ({$item->asset_name}) attendu mais non scanné.",
                        'status' => InventoryDiscrepancy::STATUS_OUVERT,
                        'reported_by' => $user->id ?? null,
                        'reported_by_name' => $user->fullName() ?? null,
                    ]
                );

                $item->update(['status' => InventoryItem::STATUS_ABSENT]);
            }

            $campaign->update([
                'status' => InventoryCampaign::STATUS_TERMINEE,
                'closed_at' => now(),
            ]);

            return $campaign->fresh();
        });
    }

    /**
     * Valide une campagne terminée (inventory.validate).
     */
    public function validateCampaign(InventoryCampaign $campaign, object $user): InventoryCampaign
    {
        if ($campaign->status !== InventoryCampaign::STATUS_TERMINEE) {
            throw new HttpException(422, 'Seule une campagne terminée peut être validée.');
        }

        $campaign->update([
            'status' => InventoryCampaign::STATUS_CLOTUREE,
            'validated_by' => $user->id ?? null,
            'validated_by_name' => $user->fullName() ?? null,
            'validated_at' => now(),
        ]);

        return $campaign->fresh();
    }

    // ------------------------------------------------------------------

    private function resolveCode(string $bearerToken, string $code): array
    {
        // Le QR contient « togopatrim://asset/{uuid} » : on tente d'abord
        // l'extraction de l'uuid, sinon lookup par code brut.
        if (preg_match('/asset\/([0-9a-f-]{36})/i', $code, $m)) {
            $uuid = $m[1];
            $lookup = $this->assets->exists($bearerToken, $uuid);
            if ($lookup['status'] === 'ok') {
                return ['status' => 'ok', 'asset' => $lookup['asset'] + ['id' => $uuid]];
            }

            return $lookup;
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $code)) {
            $lookup = $this->assets->exists($bearerToken, $code);
            if ($lookup['status'] === 'ok') {
                return ['status' => 'ok', 'asset' => $lookup['asset']];
            }

            return $lookup;
        }

        return $this->assets->lookup($bearerToken, $code);
    }
}
