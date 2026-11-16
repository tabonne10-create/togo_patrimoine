<?php

namespace App\Policies;

use App\Models\AssetAlert;
use App\Models\ServiceUser;

class AssetAlertPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.view') || $user->hasPermission('alerts.view');
    }

    public function manage(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.update')
            || $user->hasPermission('assets.create')
            || $user->hasPermission('movements.validate');
    }

    public function update(ServiceUser $user, AssetAlert $alert): bool
    {
        return $this->manage($user);
    }
}
