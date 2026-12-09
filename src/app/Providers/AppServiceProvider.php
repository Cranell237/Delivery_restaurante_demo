<?php

namespace App\Providers;

use App\Tenancy\DatabaseTenantContext;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Un solo contexto de tenant por request (RNF-MAN-03).
        $this->app->singleton(TenantManager::class);
        $this->app->singleton(DatabaseTenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Valor por defecto; ResolveTenant lo reemplaza en cada request web.
        View::share('currentTenant', null);
    }
}
