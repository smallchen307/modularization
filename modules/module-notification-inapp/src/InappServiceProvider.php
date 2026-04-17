<?php

namespace Modules\Inapp;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Inapp\Listeners\BookingCreatedListener;
use Modules\Inapp\Listeners\FormSubmittedListener;
use Modules\Inapp\Listeners\OrderPaidListener;
use Modules\Inapp\Listeners\ResourceCreatedListener;

class InappServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-notification-inapp')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        EventBus::listen('form.submitted', function ($envelope) {
            app(FormSubmittedListener::class)($envelope);
        });

        EventBus::listen('resource.created', function ($envelope) {
            app(ResourceCreatedListener::class)($envelope);
        });

        EventBus::listen('order.paid', function ($envelope) {
            app(OrderPaidListener::class)($envelope);
        });

        EventBus::listen('booking.created', function ($envelope) {
            app(BookingCreatedListener::class)($envelope);
        });
        $webRoutes = dirname(__DIR__).'/src/routes/web.php';
        if (is_file($webRoutes)) {
            require $webRoutes;
        }

    }
}
