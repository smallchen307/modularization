<?php

namespace Modules\Faq;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FaqServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-faq')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        // Public web pages (Inertia). Conditional so test environments without
        // session/web middleware don't blow up.
        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            Route::middleware(['web'])->group($webRoutes);
        }
    }
}
