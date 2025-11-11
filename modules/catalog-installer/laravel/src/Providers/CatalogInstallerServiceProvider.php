<?php

namespace SaasyKit\CatalogInstaller\Providers;

use Illuminate\Support\ServiceProvider;
use SaasyKit\CatalogInstaller\Services\ModuleInstallerService;

class CatalogInstallerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleInstallerService::class, function ($app) {
            return new ModuleInstallerService();
        });
    }

    public function boot(): void
    {
        // Reserved for future: publish config, views, etc.
    }
}
