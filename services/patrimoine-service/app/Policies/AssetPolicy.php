<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\ServiceUser;

class AssetPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.view');
    }

    public function view(ServiceUser $user, Asset $asset): bool
    {
        // Responsable régional : limité à sa région
        if ($user->hasRole('responsable_regional') && ! $user->hasPermission('assets.view')) {
            return $asset->location?->region === $user->region;
        }

        return $user->hasPermission('assets.view');
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.create');
    }

    public function update(ServiceUser $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.update');
    }

    public function delete(ServiceUser $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.delete');
    }

    public function assign(ServiceUser $user, Asset $asset): bool
    {
        return $user->hasPermission('assets.update') || $user->hasPermission('movements.create');
    }
}
