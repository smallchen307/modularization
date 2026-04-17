<?php

namespace Modules\Form;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FormServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-form')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            require $webRoutes;
        }
    }
}
