<?php

namespace Modules\Content;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-content')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        // Public web pages (Inertia). Only loaded if file exists so test
        // environments that don't need them aren't affected.
        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            // web.php file registers its own middleware group; here we just
            // include it so Inertia render routes go live.
            require $webRoutes;
        }
    }
}
