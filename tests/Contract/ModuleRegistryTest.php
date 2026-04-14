<?php

namespace Tests\Contract;

use App\Core\DomainException;
use App\Core\EventBus;
use App\Core\ModuleContract;
use App\Core\ModuleRegistry;
use App\Core\PreflightException;
use Tests\TestCase;

/**
 * Validates Ch.34.1, 34.4, 34.5, 34.7 preflight rules.
 */
class ModuleRegistryTest extends TestCase
{
    public function test_preflight_detects_missing_dependency(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', deps: ['module-missing']));

        $errors = $registry->preflight();

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('module-missing', $errors[0]);
    }

    public function test_preflight_detects_write_permission_conflict(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', perms: ['users:update']));
        $registry->register($this->stubModule('module-b', perms: ['users:update']));

        $errors = $registry->preflight();

        $this->assertTrue(collect($errors)->contains(fn ($e) => str_contains($e, 'users:update')));
    }

    public function test_preflight_allows_read_permission_overlap(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', perms: ['users:view', 'users:export']));
        $registry->register($this->stubModule('module-b', perms: ['users:view', 'users:export']));

        $errors = $registry->preflight();

        $this->assertEmpty(array_filter($errors, fn ($e) => str_contains($e, 'users:view')));
    }

    public function test_preflight_detects_route_conflict(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', routes: [['method' => 'GET', 'path' => '/api/orders']]));
        $registry->register($this->stubModule('module-b', routes: [['method' => 'GET', 'path' => '/api/orders']]));

        $errors = $registry->preflight();

        $this->assertTrue(collect($errors)->contains(fn ($e) => str_contains($e, '/api/orders')));
    }

    public function test_boot_all_throws_on_preflight_fail(): void
    {
        $this->expectException(PreflightException::class);
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', deps: ['module-missing']));
        $registry->bootAll();
    }

    public function test_boot_all_honors_dependency_order(): void
    {
        $registry = new ModuleRegistry;
        $order = [];

        $registry->register($this->stubModule('module-b', deps: ['module-a'], onBoot: function () use (&$order) {
            $order[] = 'b';
        }));
        $registry->register($this->stubModule('module-a', onBoot: function () use (&$order) {
            $order[] = 'a';
        }));

        $registry->bootAll();

        $this->assertSame(['a', 'b'], $order);
    }

    public function test_topological_order_detects_cycle(): void
    {
        $this->expectException(\RuntimeException::class);
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', deps: ['module-b']));
        $registry->register($this->stubModule('module-b', deps: ['module-a']));
        $registry->topologicalOrder();
    }

    public function test_log_only_module_must_not_emit(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-log', emits: ['anything.happened'], logOnly: true));

        $errors = $registry->preflight();

        $this->assertTrue(collect($errors)->contains(fn ($e) => str_contains($e, 'log-only')));
    }

    public function test_event_bus_auto_increments_depth(): void
    {
        $emitted = null;
        EventBus::listen('nested.event', function ($envelope) use (&$emitted) {
            $emitted = $envelope;
        });

        EventBus::listen('outer.event', function () {
            EventBus::emit('nested.event');
        });

        EventBus::emit('outer.event');

        $this->assertNotNull($emitted);
        $this->assertSame(1, $emitted->depth);
    }

    public function test_event_bus_throws_when_max_depth_exceeded(): void
    {
        $this->expectException(DomainException::class);

        for ($i = 1; $i <= EventBus::MAX_DEPTH + 2; $i++) {
            EventBus::listen("level.{$i}", function () use ($i) {
                EventBus::emit('level.'.($i + 1));
            });
        }

        EventBus::emit('level.1');
    }

    private function stubModule(
        string $code,
        array $deps = [],
        array $perms = [],
        array $routes = [],
        array $emits = [],
        bool $logOnly = false,
        ?\Closure $onBoot = null,
    ): ModuleContract {
        return new class($code, $deps, $perms, $routes, $emits, $logOnly, $onBoot) implements ModuleContract
        {
            public function __construct(
                private string $code,
                private array $deps,
                private array $perms,
                private array $routes,
                private array $emits,
                private bool $logOnly,
                private ?\Closure $onBoot,
            ) {}

            public function code(): string
            {
                return $this->code;
            }

            public function version(): string
            {
                return '0.1.0';
            }

            public function requiresCoreVersion(): string
            {
                return '>=1.0.0';
            }

            public function dependencies(): array
            {
                return $this->deps;
            }

            public function optionalDependencies(): array
            {
                return [];
            }

            public function conflicts(): array
            {
                return [];
            }

            public function emits(): array
            {
                return $this->emits;
            }

            public function listens(): array
            {
                return [];
            }

            public function permissions(): array
            {
                return $this->perms;
            }

            public function routes(): array
            {
                return $this->routes;
            }

            public function migrations(): array
            {
                return [];
            }

            public function navigation(): array
            {
                return [];
            }

            public function isLogOnly(): bool
            {
                return $this->logOnly;
            }

            public function boot(): void
            {
                if ($this->onBoot) {
                    ($this->onBoot)();
                }
            }
        };
    }
}
