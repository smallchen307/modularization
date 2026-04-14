<?php

namespace Modules\Auth;

use App\Core\ModuleContract;

class Module implements ModuleContract
{
    /** @var array */
    private static ?array $manifest = null;

    public function code(): string
    {
        return $this->manifest()['code'];
    }

    public function version(): string
    {
        return $this->manifest()['version'];
    }

    public function requiresCoreVersion(): string
    {
        return $this->manifest()['requires_core_version'];
    }

    public function dependencies(): array
    {
        return $this->manifest()['depends'] ?? [];
    }

    public function optionalDependencies(): array
    {
        return $this->manifest()['optional'] ?? [];
    }

    public function conflicts(): array
    {
        return $this->manifest()['conflicts'] ?? [];
    }

    public function emits(): array
    {
        return $this->manifest()['emits'] ?? [];
    }

    public function listens(): array
    {
        return $this->manifest()['listens'] ?? [];
    }

    public function permissions(): array
    {
        return $this->manifest()['permissions'] ?? [];
    }

    public function routes(): array
    {
        return $this->manifest()['routes'] ?? [];
    }

    public function migrations(): array
    {
        $base = dirname(__DIR__);
        return array_map(fn ($m) => $base.'/'.$m, $this->manifest()['migrations'] ?? []);
    }

    public function navigation(): array
    {
        return $this->manifest()['navigation'] ?? [];
    }

    public function isLogOnly(): bool
    {
        return $this->manifest()['log_only'] ?? false;
    }

    public function boot(): void
    {
        // Routes and listeners are wired by AuthServiceProvider to keep
        // Module focused on registration metadata. Nothing to do here.
    }

    private function manifest(): array
    {
        if (self::$manifest === null) {
            self::$manifest = json_decode(
                file_get_contents(dirname(__DIR__).'/module.json'),
                true,
                flags: JSON_THROW_ON_ERROR
            );
        }

        return self::$manifest;
    }
}
