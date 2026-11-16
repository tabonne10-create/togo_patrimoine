<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAlert;

/**
 * Détection automatique des alertes patrimoniales.
 *
 * Règles implémentées :
 * - non_localise       : bien actif sans localisation
 * - inventaire_retard  : jamais inventorié ou > 365 jours
 * - pannes_frequentes  : statut en_panne (détail des pannes via mouvements-service plus tard)
 * - sans_responsable   : bien actif sans responsable de garde
 * - sans_document      : bien actif sans aucun document
 * - a_reformer         : statut reforme
 *
 * Une alerte non résolue n'est pas dupliquée ; une alerte est
 * automatiquement résolue quand la condition n'est plus remplie.
 */
class AssetAlertService
{
    /** Nombre de jours avant alerte "inventaire en retard". */
    private const INVENTORY_DELAY_DAYS = 365;

    /**
     * Scanne tous les biens actifs et crée/résout les alertes.
     *
     * @return array{created: int, resolved: int}
     */
    public function scan(): array
    {
        $assets = Asset::with(['location', 'documents', 'alerts' => fn ($q) => $q->unresolved()])
            ->whereIn('status', [Asset::STATUS_ACTIF, Asset::STATUS_EN_PANNE, Asset::STATUS_REFORME])
            ->get();

        $created = 0;
        $resolvedAssetAlertIds = [];

        foreach ($assets as $asset) {
            $detected = $this->detectForAsset($asset);

            // Crée les alertes manquantes
            foreach ($detected as $alertData) {
                $exists = $asset->alerts->contains(
                    fn (AssetAlert $a) => $a->type === $alertData['type'] && ! $a->is_resolved
                );

                if (! $exists) {
                    AssetAlert::create([
                        'asset_id' => $asset->id,
                        'type' => $alertData['type'],
                        'severity' => $alertData['severity'],
                        'message' => $alertData['message'],
                        'detected_at' => now(),
                    ]);
                    $created++;
                }
            }

            // Résout les alertes dont la condition a disparu
            $unresolvedTypes = $asset->alerts->pluck('type')->all();
            $stillDetected = collect($detected)->pluck('type')->all();

            foreach ($asset->alerts as $alert) {
                if (! in_array($alert->type, $stillDetected)) {
                    $alert->resolve();
                    $resolvedAssetAlertIds[] = $alert->id;
                }
            }
        }

        return [
            'created' => $created,
            'resolved' => count($resolvedAssetAlertIds),
        ];
    }

    /**
     * Détecte les alertes applicables à un bien.
     *
     * @return array<int, array{type: string, severity: string, message: string}>
     */
    public function detectForAsset(Asset $asset): array
    {
        $alerts = [];

        // 1. Bien non localisé
        if (! $asset->isLocalized()) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_NON_LOCALISE,
                'severity' => AssetAlert::SEVERITY_WARNING,
                'message' => "Bien {$asset->reference} ({$asset->name}) sans localisation.",
            ];
        }

        // 2. Inventaire en retard (ou jamais réalisé)
        $days = $asset->daysSinceInventory();
        if ($days === null || $days > self::INVENTORY_DELAY_DAYS) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_INVENTAIRE_RETARD,
                'severity' => AssetAlert::SEVERITY_WARNING,
                'message' => $days === null
                    ? "Bien {$asset->reference} jamais inventorié."
                    : "Bien {$asset->reference} non inventorié depuis {$days} jours.",
            ];
        }

        // 3. Équipement en panne
        if ($asset->status === Asset::STATUS_EN_PANNE) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_PANNES_FREQUENTES,
                'severity' => AssetAlert::SEVERITY_CRITICAL,
                'message' => "Bien {$asset->reference} ({$asset->name}) actuellement en panne.",
            ];
        }

        // 4. Bien sans responsable de garde
        if ($asset->status === Asset::STATUS_ACTIF && ! $asset->responsible_user_uuid) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_SANS_RESPONSABLE,
                'severity' => AssetAlert::SEVERITY_INFO,
                'message' => "Bien {$asset->reference} actif sans responsable de garde.",
            ];
        }

        // 5. Bien sans document
        if ($asset->status === Asset::STATUS_ACTIF && $asset->documents->isEmpty()) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_SANS_DOCUMENT,
                'severity' => AssetAlert::SEVERITY_INFO,
                'message' => "Bien {$asset->reference} sans document joint (facture, acte...).",
            ];
        }

        // 6. Bien à réformer
        if ($asset->status === Asset::STATUS_REFORME) {
            $alerts[] = [
                'type' => AssetAlert::TYPE_A_REFORMER,
                'severity' => AssetAlert::SEVERITY_WARNING,
                'message' => "Bien {$asset->reference} marqué pour réforme.",
            ];
        }

        return $alerts;
    }
}
