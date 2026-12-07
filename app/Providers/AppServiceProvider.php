<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // A fully paid application gets its receipt and invoice numbers on its own
        foreach (\App\Services\ApplicationCollections::modules() as [$modelClass]) {
            $modelClass::saved(fn ($app) => \App\Services\AutoInvoice::afterSave($app));
        }

        Gate::before(function ($user, $ability) {
            return $user->hasRole(['Admin', 'Super Admin']) ? true : null;
        });
    }
}
