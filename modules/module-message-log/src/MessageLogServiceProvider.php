<?php

namespace Modules\MessageLog;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\MessageLog\Listeners\EmailFailedListener;
use Modules\MessageLog\Listeners\EmailSentListener;
use Modules\MessageLog\Listeners\InappSentListener;
use Modules\MessageLog\Listeners\LineFailedListener;
use Modules\MessageLog\Listeners\LineSentListener;

class MessageLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-message-log')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        Route::middleware(['api'])
            ->group(dirname(__DIR__).'/src/routes/api.php');

        // Register listeners through the core EventBus.
        // Each listener only persists to the database — no further emits (Ch.34.1.4).
        EventBus::listen('email.sent', function ($envelope) {
            app(EmailSentListener::class)($envelope);
        });
        EventBus::listen('email.failed', function ($envelope) {
            app(EmailFailedListener::class)($envelope);
        });
        EventBus::listen('line.sent', function ($envelope) {
            app(LineSentListener::class)($envelope);
        });
        EventBus::listen('line.failed', function ($envelope) {
            app(LineFailedListener::class)($envelope);
        });
        EventBus::listen('notification_inapp.sent', function ($envelope) {
            app(InappSentListener::class)($envelope);
        });
    }
}
