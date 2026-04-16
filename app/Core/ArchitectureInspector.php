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

        $liveRoutes = $this->liveGetRoutes();

        $modules = $this->moduleInspector->all()['modules'];

        return [
            'preset'          => $manifest['preset'] ?? null,
            'generated_at'    => $manifest['generated_at'] ?? null,
            'core_version'    => $manifest['core_version'] ?? null,
            'website_type'    => $presetConfig['website_type'] ?? null,
            'description'     => $presetConfig['description'] ?? null,
            'tech_baseline'   => $this->techBaseline(),
            'modules'         => $this->annotateModules($modules, $presetConfig),
            'optional_modules'=> $presetConfig['optional_modules'] ?? [],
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

    /**
     * Map of "/path" => true for every GET route currently registered (no
     * params, no /api, no sanctum/csrf).
     */
    public function liveGetRoutes(): array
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
            $out[$uri] = true;
        }

        return $out;
    }

    /** @return array<string, string> */
    private function techBaseline(): array
    {
        return [
            'php'      => PHP_VERSION,
            'laravel'  => app()->version(),
            'frontend' => 'Inertia 3 + React 19 + Vite 8 + Tailwind 4',
        ];
    }

    /** Attach which preset "owns" each installed module (live vs optional). */
    private function annotateModules(array $modules, ?array $presetConfig): array
    {
        $presetModules = array_flip($presetConfig['modules'] ?? []);
        $optional      = array_flip($presetConfig['optional_modules'] ?? []);

        return array_map(function ($m) use ($presetModules, $optional) {
            $origin = isset($presetModules[$m['code']]) ? 'preset'
                    : (isset($optional[$m['code']]) ? 'optional' : 'extra');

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
