<?php

namespace Modules\Invoice;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Invoice\Listeners\OrderPaidListener;
use Modules\Invoice\Services\InvoiceProvider;

class InvoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InvoiceProvider::class);

        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-invoice')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        Route::middleware('api')->group(dirname(__DIR__).'/src/routes/api.php');

        EventBus::listen('order.paid', function ($envelope) {
            app(OrderPaidListener::class)($envelope);
        });
    }
}
