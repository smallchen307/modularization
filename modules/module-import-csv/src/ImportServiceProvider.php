<?php

namespace Modules\Import;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-import-csv')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        // Register before CrudServiceProvider's wildcard route catches /admin/{resourceKey}
        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');
    }
}
