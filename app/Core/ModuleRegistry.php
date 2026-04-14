<?php

namespace App\Core;

use Composer\Semver\Semver;

/**
 * Holds installed modules + enforces Ch.34 preflight rules.
 * Pre-flight failures are hard-fail in every environment (spec requirement).
 */
class ModuleRegistry
{
    public const CORE_VERSION = '1.0.0';

    /** Write actions that must be globally unique across modules. */
    public const WRITE_ACTIONS = ['create', 'update', 'delete', 'manage', 'execute', 'void', 'refund'];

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
     * Run all 9 preflight checks per Ch.34.7.
     *
     * @return array<int, string>
     */
    public function preflight(): array
    {
        $errors = [];

        $errors = array_merge($errors, $this->checkDependencies());
        $errors = array_merge($errors, $this->checkVersionCompat());
        $errors = array_merge($errors, $this->checkConflicts());
        $errors = array_merge($errors, $this->checkTopologicalOrder());
        $errors = array_merge($errors, $this->checkEventGraph());
        $errors = array_merge($errors, $this->checkPermissionConflicts());
        $errors = array_merge($errors, $this->checkRouteConflicts());

        return $errors;
    }

    /** Returns modules in dependency order; throws on cycle. */
    public function topologicalOrder(): array
    {
        $graph = [];
        $inDegree = [];

        foreach ($this->modules as $code => $module) {
            $graph[$code] = array_filter($module->dependencies(), fn ($d) => $this->has($d));
            $inDegree[$code] = 0;
        }
        foreach ($graph as $code => $deps) {
            foreach ($deps as $dep) {
                $inDegree[$code]++;
            }
        }

        $queue = [];
        foreach ($inDegree as $code => $deg) {
            if ($deg === 0) {
                $queue[] = $code;
            }
        }

        $sorted = [];
        while (! empty($queue)) {
            sort($queue);
            $code = array_shift($queue);
            $sorted[] = $code;
            foreach ($this->modules as $other => $otherMod) {
                if (in_array($code, $otherMod->dependencies(), true)) {
                    if (--$inDegree[$other] === 0) {
                        $queue[] = $other;
                    }
                }
            }
        }

        if (count($sorted) !== count($this->modules)) {
            $cycled = array_diff(array_keys($this->modules), $sorted);
            throw new \RuntimeException('Circular dependency among: '.implode(', ', $cycled));
        }

        return $sorted;
    }

    public function bootAll(): void
    {
        $errors = $this->preflight();
        if (! empty($errors)) {
            throw new PreflightException($errors);
        }

        foreach ($this->topologicalOrder() as $code) {
            $this->modules[$code]->boot();
        }
    }

    // ---------------- Checks ----------------

    private function checkDependencies(): array
    {
        $errors = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->dependencies() as $dep) {
                if (! $this->has($dep)) {
                    $errors[] = "Module {$code} depends on {$dep} which is not registered";
                }
            }
        }

        return $errors;
    }

    private function checkVersionCompat(): array
    {
        $errors = [];
        foreach ($this->modules as $code => $module) {
            $req = $module->requiresCoreVersion();
            if (! Semver::satisfies(self::CORE_VERSION, $req)) {
                $errors[] = "Module {$code} requires core {$req} but current core is ".self::CORE_VERSION;
            }
        }

        return $errors;
    }

    private function checkConflicts(): array
    {
        $errors = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->conflicts() as $other) {
                if ($this->has($other)) {
                    $errors[] = "Module {$code} conflicts with {$other}";
                }
            }
        }

        return $errors;
    }

    private function checkTopologicalOrder(): array
    {
        try {
            $this->topologicalOrder();
        } catch (\RuntimeException $e) {
            return [$e->getMessage()];
        }

        return [];
    }

    /** Ch.34.1 event DAG + log-only enforcement. */
    private function checkEventGraph(): array
    {
        $errors = [];

        // 1. log-only modules must not emit
        foreach ($this->modules as $code => $module) {
            if ($module->isLogOnly() && ! empty($module->emits())) {
                $errors[] = "Module {$code} is log-only but emits events: ".implode(', ', $module->emits());
            }
        }

        // 2. Build event DAG and detect cycles at event level
        $edges = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->listens() as $incoming => $outgoing) {
                foreach ((array) $outgoing as $out) {
                    $edges[$incoming][] = $out;
                }
            }
        }

        foreach ($edges as $start => $_) {
            if ($cycle = $this->findEventCycle($edges, $start, [])) {
                $errors[] = 'Event cycle detected: '.implode(' -> ', $cycle);

                return array_unique($errors);
            }
        }

        return $errors;
    }

    private function findEventCycle(array $edges, string $node, array $visited): ?array
    {
        if (in_array($node, $visited, true)) {
            $idx = array_search($node, $visited, true);

            return array_merge(array_slice($visited, $idx), [$node]);
        }

        $visited[] = $node;
        foreach ($edges[$node] ?? [] as $next) {
            if ($cycle = $this->findEventCycle($edges, $next, $visited)) {
                return $cycle;
            }
        }

        return null;
    }

    /** Ch.34.5: write actions must be unique; read actions (view/export) may overlap. */
    private function checkPermissionConflicts(): array
    {
        $owners = [];
        $errors = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->permissions() as $perm) {
                [, $action] = array_pad(explode(':', $perm, 2), 2, '');
                if (! in_array($action, self::WRITE_ACTIONS, true)) {
                    continue;
                }
                if (isset($owners[$perm])) {
                    $errors[] = "Permission {$perm} (write) claimed by both {$owners[$perm]} and {$code}";
                }
                $owners[$perm] = $code;
            }
        }

        return $errors;
    }

    /** Ch.34.7 item 6: REST route uniqueness. */
    private function checkRouteConflicts(): array
    {
        $owners = [];
        $errors = [];
        foreach ($this->modules as $code => $module) {
            foreach ($module->routes() as $route) {
                $key = strtoupper($route['method']).' '.$route['path'];
                if (isset($owners[$key])) {
                    $errors[] = "Route {$key} claimed by both {$owners[$key]} and {$code}";
                }
                $owners[$key] = $code;
            }
        }

        return $errors;
    }
}
