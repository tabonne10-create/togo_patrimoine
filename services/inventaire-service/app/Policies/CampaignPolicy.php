<?php

namespace App\Policies;

use App\Models\InventoryCampaign;
use App\Models\ServiceUser;

/**
 * Authorization des campagnes et scans d'inventaire.
 *
 * - Consultation : inventory.view (agent, gestionnaire, comptable,
 *   régional, auditeur, décideur l'ont tous dans la matrice auth).
 * - Gestion des campagnes : inventory.manage (comptable, admin).
 * - Scan terrain : inventory.scan (agent, admin).
 * - Validation : inventory.validate (comptable, admin).
 * - Le responsable régional ne voit que sa région.
 */
class CampaignPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('inventory.view');
    }

    public function view(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        // Responsable régional : limité à sa région
        if ($user->hasRole('responsable_regional') && $user->region) {
            return $campaign->region === null || $campaign->region === $user->region;
        }

        return true;
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('inventory.manage');
    }

    public function update(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.manage')
            && in_array($campaign->status, [
                InventoryCampaign::STATUS_BROUILLON,
                InventoryCampaign::STATUS_EN_COURS,
            ]);
    }

    public function manageItems(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.manage')
            && $campaign->status === InventoryCampaign::STATUS_BROUILLON;
    }

    public function start(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.manage')
            && $campaign->status === InventoryCampaign::STATUS_BROUILLON;
    }

    public function scan(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.scan')
            && $campaign->isOpen();
    }

    public function close(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.manage')
            && $campaign->status === InventoryCampaign::STATUS_EN_COURS;
    }

    public function validateCampaign(ServiceUser $user, InventoryCampaign $campaign): bool
    {
        return $user->hasPermission('inventory.validate')
            && $campaign->status === InventoryCampaign::STATUS_TERMINEE;
    }
}
