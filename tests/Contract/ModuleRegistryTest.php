<?php

namespace Tests\Contract;

use App\Core\EventBus;
use App\Core\ModuleContract;
use App\Core\ModuleRegistry;
use Tests\TestCase;

/**
 * Validates Ch.34.4 (dependency resolution) and Ch.34.5 (permission conflict).
 */
class ModuleRegistryTest extends TestCase
{
    public function test_preflight_detects_missing_dependency(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', ['module-missing']));

        $errors = $registry->preflight();

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('module-missing', $errors[0]);
    }

    public function test_preflight_detects_permission_conflict(): void
    {
        $registry = new ModuleRegistry;
        $registry->register($this->stubModule('module-a', [], ['users:edit']));
        $registry->register($this->stubModule('module-b', [], ['users:edit']));

        $errors = $registry->preflight();

        $this->assertNotEmpty($errors);
        $this->assertTrue(collect($errors)->contains(fn ($e) => str_contains($e, 'users:edit')));
    }

    public function test_boot_all_honors_dependency_order(): void
    {
        $registry = new ModuleRegistry;
        $order = [];

        $registry->register($this->stubModule('module-b', ['module-a'], [], function () use (&$order) {
            $order[] = 'b';
        }));
        $registry->register($this->stubModule('module-a', [], [], function () use (&$order) {
            $order[] = 'a';
        }));

        $registry->bootAll();

        $this->assertSame(['a', 'b'], $order);
    }

    public function test_event_bus_enforces_depth_limit(): void
    {
        $this->expectException(\RuntimeException::class);
        EventBus::emit('test.event', [], EventBus::MAX_DEPTH + 1);
    }

    private function stubModule(string $code, array $deps = [], array $perms = [], ?\Closure $onBoot = null): ModuleContract
    {
        return new class($code, $deps, $perms, $onBoot) implements ModuleContract
        {
            public function __construct(
                private string $code,
                private array $deps,
                private array $perms,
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

            public function dependencies(): array
            {
                return $this->deps;
            }

            public function emits(): array
            {
                return [];
            }

            public function listens(): array
            {
                return [];
            }

            public function permissions(): array
            {
                return $this->perms;
            }

            public function register(ModuleRegistry $registry): void {}

            public function boot(): void
            {
                if ($this->onBoot) {
                    ($this->onBoot)();
                }
            }
        };
    }
}
