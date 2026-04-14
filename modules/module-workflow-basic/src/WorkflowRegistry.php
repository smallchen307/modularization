<?php

namespace Modules\Workflow;

/**
 * Static registry for workflow definitions per resourceKey.
 * Other modules (or app-level service providers) call register() during
 * boot to declare a state machine for a CRUD resource.
 */
class WorkflowRegistry
{
    /** @var array<string, array<string, mixed>> */
    private static array $workflows = [];

    /**
     * @param  array{
     *   model:string,
     *   state_field?:string,
     *   initial_state:string,
     *   transitions: array<int, array{
     *     from:string|array<int,string>,
     *     to:string,
     *     label?:string,
     *     permission?:string,
     *     requires_confirm?:bool,
     *     requires_comment?:bool,
     *     guards?:array<int,string>,
     *     side_effects?:array<int,string>
     *   }>
     * } $config
     */
    public static function register(string $resourceKey, array $config): void
    {
        $config['state_field'] ??= 'status';
        self::$workflows[$resourceKey] = $config;
    }

    public static function get(string $resourceKey): ?array
    {
        return self::$workflows[$resourceKey] ?? null;
    }

    public static function has(string $resourceKey): bool
    {
        return isset(self::$workflows[$resourceKey]);
    }

    public static function flush(): void
    {
        self::$workflows = [];
    }

    /**
     * Find legal transitions out of a given state for the given resource.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function transitionsFrom(string $resourceKey, string $currentStatus): array
    {
        $config = self::get($resourceKey);
        if (! $config) {
            return [];
        }

        $matches = [];
        foreach ($config['transitions'] as $t) {
            $froms = is_array($t['from']) ? $t['from'] : [$t['from']];
            if (in_array($currentStatus, $froms, true)) {
                $matches[] = $t;
            }
        }

        return $matches;
    }
}
