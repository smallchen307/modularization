<?php

namespace Modules\Dashboard;

use App\Core\ModuleRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-dashboard')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');

        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            require $webRoutes;
        }

        // Default cards — counts that every install can compute.
        DashboardRegistry::registerCard(
            key: 'total_users',
            label: '使用者總數',
            value: fn () => User::query()->whereNull('anonymized_at')->count(),
            permission: 'users:view',
            group: 'users',
            format: 'integer',
        );
    }
}
