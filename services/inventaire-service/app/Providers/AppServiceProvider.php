<?php

namespace App\Providers;

use App\Models\InventoryCampaign;
use App\Policies\CampaignPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // CampaignPolicy n'est pas auto-découverte (nom ≠ InventoryCampaignPolicy)
        Gate::policy(InventoryCampaign::class, CampaignPolicy::class);
    }
}
