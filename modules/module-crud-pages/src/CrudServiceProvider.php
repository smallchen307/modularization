<?php

namespace Modules\Crud;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CrudServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-crud-pages')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');
        Route::middleware('web')->group(dirname(__DIR__).'/src/routes/web.php');
    }
}
