<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\ServiceUser;

class CategoryPolicy
{
    public function viewAny(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.view');
    }

    public function view(ServiceUser $user, Category $category): bool
    {
        return $user->hasPermission('assets.view');
    }

    public function create(ServiceUser $user): bool
    {
        return $user->hasPermission('assets.create');
    }

    public function update(ServiceUser $user, Category $category): bool
    {
        return $user->hasPermission('assets.create');
    }

    public function delete(ServiceUser $user, Category $category): bool
    {
        return $user->hasPermission('assets.delete');
    }
}
