<?php

namespace Modules\I18n;

use App\Core\ModuleRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\I18n\Services\LocaleResolver;

class I18nServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LocaleResolver::class);

        $this->app->afterResolving(ModuleRegistry::class, function (ModuleRegistry $registry) {
            if (! $registry->has('module-i18n')) {
                $registry->register(new Module);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        $this->loadJsonTranslationsFrom(dirname(__DIR__).'/lang');

        Route::middleware(['api', \Modules\I18n\Http\Middleware\SetLocale::class])
            ->group(dirname(__DIR__).'/src/routes/api.php');
    }
}
