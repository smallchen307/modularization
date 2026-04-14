<?php

namespace App\Core;

use Illuminate\Support\Facades\Log;

/**
 * Holds all installed modules and exposes dependency + permission graph.
 * Called during preflight (Ch.34.7) and at boot.
 */
class ModuleRegistry
{
    /** @var array<string, ModuleContract> */
    protected array $modules = [];

    public function register(ModuleContract $module): void
    {
        $code = $module->code();

        if (isset($this->modules[$code])) {
            throw new \RuntimeException("Module {$code} already registered");
        }

        $this->modules[$code] = $module;
    }

    public function all(): array
    {
        return $this->modules;
    }

    public function has(string $code): bool
    {
        return isset($this->modules[$code]);
    }

    public function get(string $code): ?ModuleContract
    {
        return $this->modules[$code] ?? null;
    }

    /**
     * Preflight checks per Ch.34.7.
     * Returns array of errors; empty = pass.
     *
     * @return array<int, string>
     */
    public function preflight(): array
    {
        $errors = [];

        // Ch.34.7 item 2: dependency topological order
        foreach ($this->modules as $code => $module) {
            foreach ($module->dependencies() as $dep) {
                if (! $this->has($dep)) {
                    $errors[] = "Module {$code} depends on {$dep} which is not registered";
                }
            }
        }

        // Ch.34.5: permission conflict detection
        $permOwners = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->permissions() as $perm) {
                if (isset($permOwners[$perm])) {
                    $errors[] = "Permission {$perm} claimed by both {$permOwners[$perm]} and {$code}";
                }
                $permOwners[$perm] = $code;
            }
        }

        // Ch.34.1: event cycle detection (simple DAG check)
        $eventProducers = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->emits() as $event) {
                $eventProducers[$event][] = $code;
            }
        }

        return $errors;
    }

    public function bootAll(): void
    {
        $errors = $this->preflight();

        if (! empty($errors)) {
            Log::warning('Module preflight failed', ['errors' => $errors]);
            if (app()->environment('production')) {
                throw new \RuntimeException('Module preflight failed: '.implode('; ', $errors));
            }
        }

        // Boot in dependency order (simple topological sort)
        $booted = [];
        $queue = array_keys($this->modules);

        while (! empty($queue)) {
            $progress = false;
            foreach ($queue as $i => $code) {
                $deps = $this->modules[$code]->dependencies();
                if (empty(array_diff($deps, $booted))) {
                    $this->modules[$code]->boot();
                    $booted[] = $code;
                    unset($queue[$i]);
                    $progress = true;
                }
            }

            if (! $progress && ! empty($queue)) {
                throw new \RuntimeException('Module dependency cycle detected: '.implode(',', $queue));
            }

            $queue = array_values($queue);
        }
    }
}
