<?php

namespace App\Core;

/**
 * ModuleContract implementation backed directly by a parsed module.json
 * array. Used by AssemblerPreflight so it can run registry checks over
 * raw filesystem manifests without having to boot each module.
 */
class ManifestModule implements ModuleContract
{
    public function __construct(private readonly array $manifest) {}

    public function code(): string { return $this->manifest['code']; }
    public function version(): string { return $this->manifest['version']; }
    public function requiresCoreVersion(): string { return $this->manifest['requires_core_version']; }
    public function dependencies(): array { return $this->manifest['depends'] ?? []; }
    public function optionalDependencies(): array { return $this->manifest['optional'] ?? []; }
    public function conflicts(): array { return $this->manifest['conflicts'] ?? []; }
    public function emits(): array { return $this->manifest['emits'] ?? []; }
    public function listens(): array { return $this->manifest['listens'] ?? []; }
    public function permissions(): array { return $this->manifest['permissions'] ?? []; }
    public function routes(): array { return $this->manifest['routes'] ?? []; }
    public function migrations(): array { return $this->manifest['migrations'] ?? []; }
    public function navigation(): array { return $this->manifest['navigation'] ?? []; }
    public function isLogOnly(): bool { return $this->manifest['log_only'] ?? false; }
    public function boot(): void {}
}
