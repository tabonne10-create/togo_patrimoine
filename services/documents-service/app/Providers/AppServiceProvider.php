<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        // DocumentPolicy est auto-découverte (Document → DocumentPolicy).
    }
}
