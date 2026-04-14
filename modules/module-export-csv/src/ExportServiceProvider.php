<?php

namespace Modules\Export;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ExportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-export-csv')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        // Register before CrudServiceProvider's wildcard route catches /api/{resourceKey}
        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');
    }
}
