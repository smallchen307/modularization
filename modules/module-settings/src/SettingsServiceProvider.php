<?php

namespace Modules\Settings;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Settings\Services\SettingsStore;

class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind SettingsStore as a singleton so the in-memory cache is shared.
        $this->app->singleton(SettingsStore::class);

        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-settings')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');

        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            require $webRoutes;
        }
    }
}
