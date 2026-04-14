<?php

namespace App\Providers;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\LocalStorage;
use App\Core\ModuleRegistry;
use App\Core\StorageInterface;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class);
        $this->app->bind(StorageInterface::class, LocalStorage::class);
    }

    public function boot(): void
    {
        // Modules self-register via their own ServiceProviders which call
        // ModuleRegistry::register(). Boot order enforced by registry preflight.
        $registry = $this->app->make(ModuleRegistry::class);
        $registry->bootAll();
    }
}
