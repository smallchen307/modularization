<?php

namespace App\Core;

use Illuminate\Support\Facades\Route;

/**
 * /_architecture 的資料源 — 把 .assembler-manifest.json 的 preset_config
 * 餵給 Inertia 頁面，並對每個 live entry 比對 runtime registered routes，
 * 標出 drift（preset 宣稱 live 但實際未註冊）。
 *
 * 與 ModuleInspector (runtime health) 區別：
 *   /_modules        — 現在每顆模組有沒有真的啟動
 *   /_architecture   — 這個專案為什麼長這樣、是怎麼組出來的
 */
class ArchitectureInspector
{
    public function __construct(private readonly ModuleInspector $moduleInspector) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $manifest = $this->loadManifest();
        $presetConfig = $manifest['preset_config'] ?? null;

        // Prefer manifest.modules (= what was actually assembled into THIS
        // project) over ModuleInspector.all() which returns every module
        // registered at runtime. In assembled projects they match; in the
        // registry repo (no manifest) fall back to runtime registry so
        // /_architecture is still useful for browsing the registry.
        $runtimeModules = $this->moduleInspector->all()['modules'];
        if (! empty($manifest['modules'])) {
            $wanted = array_flip($manifest['modules']);
            $runtimeModules = array_values(array_filter(
                $runtimeModules,
                fn ($m) => isset($wanted[$m['code']]),
            ));
        }

        // liveGetRoutes limited to this project's modules so drift detection
        // matches assembled reality rather than registry full set.
        $liveRoutes = $this->liveGetRoutes($manifest['modules'] ?? null);

        return [
            'preset'          => $manifest['preset'] ?? null,
            'generated_at'    => $manifest['generated_at'] ?? null,
            'core_version'    => $manifest['core_version'] ?? null,
            'website_type'    => $presetConfig['website_type'] ?? null,
            'description'     => $presetConfig['description'] ?? null,
            'tech_baseline'   => $this->techBaseline(),
            'modules'         => $this->annotateModules($runtimeModules, $presetConfig),
            'optional_modules'=> $presetConfig['optional_modules'] ?? [],
            'feature_packs'   => $this->annotateFeaturePacks(
                $presetConfig['feature_packs'] ?? [],
                array_column($runtimeModules, 'code')
            ),
            'dependency_graph'=> $this->buildDependencyGraph($runtimeModules),
            'managed_objects' => $this->annotatePlannedList($presetConfig['managed_objects'] ?? [], $liveRoutes, ['route_admin', 'route_public']),
            'admin_entries'   => $this->annotatePlannedList($presetConfig['admin_entries']   ?? [], $liveRoutes, ['path']),
            'public_entries'  => $this->annotatePlannedList($presetConfig['public_entries']  ?? [], $liveRoutes, ['path']),
            'seeders'         => $presetConfig['seeders']    ?? [],
            'acceptance'      => $presetConfig['acceptance'] ?? [],
            'drift'           => $this->detectDrift($presetConfig, $liveRoutes),
        ];
    }

    /**
     * Check 每個 non-planned admin/public/managed entry 是否真的有對應 GET route。
     * 供 /_architecture 上方 banner + AssemblerPreflight check #10 共用。
     *
     * @return array<int, array{severity:string, field:string, path:string, message:string}>
     */
    public function detectDrift(?array $presetConfig, ?array $liveRoutes = null): array
    {
        if (! $presetConfig) {
            return [];
        }
        $liveRoutes ??= $this->liveGetRoutes();
        $drift = [];

        $checkList = function (array $items, string $field, string $pathKey) use ($liveRoutes, &$drift) {
            foreach ($items as $item) {
                $planned = $item['planned'] ?? false;
                $path = $item[$pathKey] ?? null;
                if (! $path || $planned) {
                    continue;
                }
                if (! isset($liveRoutes[$path])) {
                    $drift[] = [
                        'severity' => 'fail',
                        'field'    => $field,
                        'path'     => $path,
                        'message'  => "preset 宣稱 live 但沒對應 GET route — 該標 planned=true 或補 controller",
                    ];
                }
            }
        };

        $checkList($presetConfig['admin_entries']   ?? [], 'admin_entries',   'path');
        $checkList($presetConfig['public_entries']  ?? [], 'public_entries',  'path');
        foreach ($presetConfig['managed_objects']   ?? [] as $obj) {
            foreach (['route_admin', 'route_public'] as $key) {
                $path = $obj[$key] ?? null;
                $planned = $obj['planned'] ?? false;
                if (! $path || $planned) {
                    continue;
                }
                if (! isset($liveRoutes[$path])) {
                    $drift[] = [
                        'severity' => 'fail',
                        'field'    => 'managed_objects',
                        'path'     => $path,
                        'message'  => "managed_object.{$key} 宣稱 live 但沒對應 GET route",
                    ];
                }
            }
        }

        foreach ($presetConfig['seeders'] ?? [] as $seeder) {
            $planned = $seeder['planned'] ?? false;
            if ($planned) {
                continue;
            }
            if (! class_exists($seeder['class'] ?? '')) {
                $drift[] = [
                    'severity' => 'fail',
                    'field'    => 'seeders',
                    'path'     => $seeder['class'] ?? '?',
                    'message'  => "seeder class 宣稱 live 但 autoload 找不到",
                ];
            }
        }

        return $drift;
    }

    /** Routes the host framework itself registers (routes/web.php) — always
     *  considered live regardless of which preset is under test. */
    private const FRAMEWORK_PATHS = ['/', '/up', '/_modules', '/_architecture', '/_auth/whoami'];

    /**
     * Map of "/path" => true for every GET route currently registered (no
     * params, no /api, no sanctum/csrf).
     *
     * When $restrictToModules is provided, a route is only counted if it is
     * owned by one of those modules (per ModuleInspector::routeBelongsToModule)
     * or is a framework route from routes/web.php. This simulates the
     * "only this preset's modules are installed" scenario inside the registry
     * repo so preset:lint cannot falsely pass by borrowing routes from other
     * modules installed side-by-side.
     *
     * @param  array<int, string>|null  $restrictToModules
     */
    public function liveGetRoutes(?array $restrictToModules = null): array
    {
        $out = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = '/'.ltrim($route->uri(), '/');
            if (str_starts_with($uri, '/api/') || str_contains($uri, '{') || str_starts_with($uri, '/sanctum')) {
                continue;
            }

            if ($restrictToModules !== null) {
                if (in_array($uri, self::FRAMEWORK_PATHS, true)) {
                    // always OK
                } else {
                    $owned = false;
                    foreach ($restrictToModules as $code) {
                        if (ModuleInspector::routeBelongsToModule($route, $code)) {
                            $owned = true;
                            break;
                        }
                    }
                    if (! $owned) {
                        continue;
                    }
                }
            }

            $out[$uri] = true;
        }

        return $out;
    }

    /**
     * Complete technical baseline per §4.3 — backend/frontend/build/styling/
     * auth/db/queue/mail/storage 全部可讀。值來自 runtime config 以反映
     * 實際 .env 設定，不是 hard-coded。
     *
     * @return array<string, string>
     */
    private function techBaseline(): array
    {
        return [
            'backend'  => 'Laravel '.app()->version().' / PHP '.PHP_VERSION,
            'frontend' => 'Inertia 3 + React 19',
            'build'    => 'Vite 8 + laravel-vite-plugin 3',
            'styling'  => 'Tailwind CSS 4 (CSS-first config via @tailwindcss/vite)',
            'auth'     => 'Sanctum '.($this->sanctumVersion() ?? 'installed').' (stateful SPA + bearer token)',
            'db'       => config('database.default').' ('.(config('database.connections.'.config('database.default').'.driver')).')',
            'queue'    => config('queue.default'),
            'mail'     => config('mail.default'),
            'storage'  => config('filesystems.default'),
            'session'  => config('session.driver'),
            'cache'    => config('cache.default'),
        ];
    }

    private function sanctumVersion(): ?string
    {
        $composer = base_path('composer.lock');
        if (! is_file($composer)) {
            return null;
        }
        $lock = json_decode(file_get_contents($composer), true);
        foreach ($lock['packages'] ?? [] as $p) {
            if ($p['name'] === 'laravel/sanctum') {
                return ltrim($p['version'] ?? '', 'v');
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $featurePacks
     * @param array<int, string>               $installedModules
     * @return array<int, array<string, mixed>>
     */
    private function annotateFeaturePacks(array $featurePacks, array $installedModules): array
    {
        $installed = array_flip($installedModules);

        return array_map(function ($pack) use ($installed) {
            $present = [];
            $missing = [];
            foreach ($pack['modules'] ?? [] as $m) {
                if (isset($installed[$m])) {
                    $present[] = $m;
                } else {
                    $missing[] = $m;
                }
            }
            $pack['modules_present'] = $present;
            $pack['modules_missing'] = $missing;
            $pack['fully_installed'] = count($missing) === 0;

            return $pack;
        }, $featurePacks);
    }

    /**
     * Build a graph so the UI can render "which modules depend on which".
     *
     * Each node: {code, deps[], dependents[], is_base}
     *   is_base — true if the module is a foundational dep (auth, rbac, crud,
     *   settings, file-upload) that 3+ other modules pull in.
     *
     * @param array<int, array<string, mixed>> $modules
     * @return array<string, array<string, mixed>>
     */
    private function buildDependencyGraph(array $modules): array
    {
        $graph = [];
        $dependents = [];

        foreach ($modules as $m) {
            $code = $m['code'];
            $deps = $m['dependencies'] ?? [];
            $graph[$code] = [
                'code'       => $code,
                'deps'       => $deps,
                'dependents' => [],
                'is_base'    => false,
            ];
            foreach ($deps as $d) {
                $dependents[$d][] = $code;
            }
        }

        // Fill dependents + mark base modules (depended on by 3+ others)
        foreach ($graph as $code => &$node) {
            $node['dependents'] = $dependents[$code] ?? [];
            $node['is_base']    = count($node['dependents']) >= 3;
        }

        return $graph;
    }

    /**
     * Classify each module by how it got here, per §4.4:
     *   preset      — explicitly listed in preset.modules
     *   optional    — listed in preset.optional_modules and installed
     *   transitive  — pulled in by another module's `depends` (not in preset)
     *   extra       — manually added by user outside preset/optional
     */
    private function annotateModules(array $modules, ?array $presetConfig): array
    {
        $presetModules = array_flip($presetConfig['modules'] ?? []);
        $optional      = array_flip($presetConfig['optional_modules'] ?? []);

        // Which modules are deps-of-some-preset-module?
        $transitiveFromPreset = [];
        foreach ($modules as $m) {
            if (! isset($presetModules[$m['code']])) {
                continue;
            }
            foreach ($m['dependencies'] ?? [] as $d) {
                $transitiveFromPreset[$d] = true;
            }
        }

        return array_map(function ($m) use ($presetModules, $optional, $transitiveFromPreset) {
            $code = $m['code'];
            if (isset($presetModules[$code])) {
                $origin = 'preset';
            } elseif (isset($optional[$code])) {
                $origin = 'optional';
            } elseif (isset($transitiveFromPreset[$code])) {
                $origin = 'transitive';
            } else {
                $origin = 'extra';
            }

            return $m + ['origin' => $origin];
        }, $modules);
    }

    /**
     * Leave items as-is; Sprint A's `planned` flag already marks status.
     * Included here as a hook for future fields (e.g. auto-detect `live` from route match).
     */
    private function annotatePlannedList(array $items, array $liveRoutes, array $pathKeys): array
    {
        return array_map(function ($item) use ($liveRoutes, $pathKeys) {
            foreach ($pathKeys as $key) {
                if (! empty($item[$key]) && isset($liveRoutes[$item[$key]])) {
                    $item['_live_verified'] = true;
                    break;
                }
            }

            return $item;
        }, $items);
    }

    private function loadManifest(): array
    {
        $path = base_path('.assembler-manifest.json');

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?? []) : [];
    }
}
