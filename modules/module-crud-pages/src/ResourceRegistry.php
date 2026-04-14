<?php

namespace Modules\Crud;

/**
 * Holds all ResourceManifest registered by the host project (or other modules).
 * Stage 4 ships the registry; real resources are registered from project code.
 */
class ResourceRegistry
{
    /** @var array<string, ResourceManifest> */
    private static array $manifests = [];

    public static function register(ResourceManifest $manifest): void
    {
        self::$manifests[$manifest->resourceKey] = $manifest;
    }

    public static function get(string $resourceKey): ?ResourceManifest
    {
        return self::$manifests[$resourceKey] ?? null;
    }

    /** @return array<string, ResourceManifest> */
    public static function all(): array
    {
        return self::$manifests;
    }

    /** @return array<int, string> */
    public static function derivedPermissions(): array
    {
        $out = [];
        foreach (self::$manifests as $m) {
            array_push($out, ...$m->permissionKeys());
        }

        return $out;
    }

    public static function flush(): void
    {
        self::$manifests = [];
    }
}
