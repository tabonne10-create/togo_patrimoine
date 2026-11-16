<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\ServiceUser;

class LocationPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.view');
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.create');
    }

    public function update(ServiceUser $user, Location $location): bool
    {
        return $user->hasPermission('assets.create');
    }

    public function delete(ServiceUser $user, Location $location): bool
    {
        return $user->hasPermission('assets.delete');
    }
}
