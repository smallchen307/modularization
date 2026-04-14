<?php

namespace Modules\Dashboard;

/**
 * Static registry where other modules contribute dashboard cards and charts.
 * Follows the ResourceRegistry pattern (Stage 4) for a familiar integration
 * surface: any service provider can call DashboardRegistry::registerCard()
 * during boot; permissions are enforced at render time by the controller.
 */
class DashboardRegistry
{
    /** @var array<string, array{key:string,label:string,value:callable,permission:?string,group:?string,format:?string}> */
    private static array $cards = [];

    /** @var array<string, array{key:string,label:string,type:string,data:callable,permission:?string}> */
    private static array $charts = [];

    /**
     * @param callable():(int|float|string|array) $value
     */
    public static function registerCard(
        string $key,
        string $label,
        callable $value,
        ?string $permission = null,
        ?string $group = null,
        ?string $format = null,
    ): void {
        self::assertValidKey($key);
        self::$cards[$key] = [
            'key' => $key,
            'label' => $label,
            'value' => $value,
            'permission' => $permission,
            'group' => $group,
            'format' => $format,
        ];
    }

    /**
     * @param callable():array $data
     */
    public static function registerChart(
        string $key,
        string $label,
        string $type,
        callable $data,
        ?string $permission = null,
    ): void {
        if (! in_array($type, ['line', 'bar', 'pie'], true)) {
            throw new \InvalidArgumentException("Chart type must be line|bar|pie; got {$type}");
        }

        self::assertValidKey($key);
        self::$charts[$key] = [
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'data' => $data,
            'permission' => $permission,
        ];
    }

    /** @return array<string, array<string,mixed>> */
    public static function cards(): array
    {
        return self::$cards;
    }

    public static function card(string $key): ?array
    {
        return self::$cards[$key] ?? null;
    }

    /** @return array<string, array<string,mixed>> */
    public static function charts(): array
    {
        return self::$charts;
    }

    public static function chart(string $key): ?array
    {
        return self::$charts[$key] ?? null;
    }

    public static function flush(): void
    {
        self::$cards = [];
        self::$charts = [];
    }

    /** Slug rule mirrors the chart route regex so registry/URL contracts match. */
    private static function assertValidKey(string $key): void
    {
        if (! preg_match('/^[a-z][a-z0-9_-]*$/', $key)) {
            throw new \InvalidArgumentException("Dashboard key must match /^[a-z][a-z0-9_-]*$/; got '{$key}'");
        }
    }
}
