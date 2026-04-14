<?php

namespace Modules\Rbac;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Rbac\Services\PermissionChecker;

class RbacServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-rbac-basic')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');
        Route::middleware('web')->group(dirname(__DIR__).'/src/routes/web.php');

        // FR-RBAC-007: 'can:<permission>' Gate
        // Wildcard gate — any permission string routes to PermissionChecker.
        Gate::before(function ($user, string $ability) {
            return PermissionChecker::userHas($user, $ability) ? true : null;
        });
    }
}
