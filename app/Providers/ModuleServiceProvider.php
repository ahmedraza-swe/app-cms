<?php

namespace App\Providers;

use App\Models\Module;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Safety for fresh installs
        if (! Schema::hasTable('modules') || ! Schema::hasColumn('modules', 'is_enabled')) {
            return;
        }

        // Make sure core catalog-installer row exists if folder is present
        $this->ensureCatalogInstallerModuleExists();

        // Load only enabled modules
        $modules = Module::where('is_enabled', true)->get();

        foreach ($modules as $module) {
            $this->bootModule($module);
        }
    }

    protected function ensureCatalogInstallerModuleExists(): void
    {
        $code = 'catalog-installer';
        $folder = base_path('modules/' . $code);

        if (! File::isDirectory($folder)) {
            return;
        }

        Module::firstOrCreate(
            ['code' => $code],
            [
                'vendor'       => 'SaasyKit',
                'name'         => 'Catalog & Installer',
                'description'  => 'Core catalog and module installer.',
                'icon_url'     => null,
                'homepage_url' => null,
                'type'         => 'core',
                'visibility'   => 'private',
                'is_enabled'   => true,
            ]
        );
    }

    protected function bootModule(Module $module): void
    {
        $code = $module->code;
        if (! $code) {
            return;
        }

        // modules/{code}/laravel
        $base = base_path('modules/' . $code . '/laravel');

        if (! File::isDirectory($base)) {
            return;
        }

        // 1) Auto-register module service provider from module.json (if any)
        $this->registerModuleServiceProvider($code, $base);

        // 2) Routes (web + api)
        $webRoutes = $base . '/routes/web.php';
        if (File::isFile($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }

        $apiRoutes = $base . '/routes/api.php';
        if (File::isFile($apiRoutes)) {
            Route::prefix('api')
                ->middleware('api')
                ->group($apiRoutes);
        }

        // 3) Migrations
        $migrations = $base . '/database/migrations';
        if (File::isDirectory($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        // 4) Views
        $views = $base . '/resources/views';
        if (File::isDirectory($views)) {
            $this->loadViewsFrom($views, $code);
        }
    }

    protected function registerModuleServiceProvider(string $code, string $base): void
    {
        $moduleJsonPath = base_path('modules/' . $code . '/module.json');

        if (! File::isFile($moduleJsonPath)) {
            return;
        }

        $raw = File::get($moduleJsonPath);
        $meta = json_decode($raw, true);

        if (! is_array($meta)) {
            return;
        }

        $providerClass = data_get($meta, 'server.laravel.service_provider');

        if (! is_string($providerClass) || $providerClass === '') {
            return;
        }

        // Require all PHP files under src/ so provider + its services/resources are available
        $srcDir = $base . '/src';

        if (File::isDirectory($srcDir)) {
            foreach (File::allFiles($srcDir) as $file) {
                if ($file->getExtension() === 'php') {
                    require_once $file->getPathname();
                }
            }
        }

        if (class_exists($providerClass)) {
            app()->register($providerClass);
        }
    }
}
