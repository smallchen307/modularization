<?php

namespace Modules\Email;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Email\Listeners\FormSubmittedListener;
use Modules\Email\Listeners\UserPasswordResetListener;
use Modules\Email\Listeners\UserRegisteredListener;

class EmailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-notification-email')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        // Register event listeners through the core EventBus.
        // Resolve listeners from the IoC container so constructor dependencies are injected.
        EventBus::listen('user.registered', function ($envelope) {
            app(UserRegisteredListener::class)($envelope);
        });
        EventBus::listen('user.password_reset', function ($envelope) {
            app(UserPasswordResetListener::class)($envelope);
        });
        EventBus::listen('form.submitted', function ($envelope) {
            app(FormSubmittedListener::class)($envelope);
        });
    }
}
