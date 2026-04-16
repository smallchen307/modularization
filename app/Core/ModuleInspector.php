<?php

namespace App\Core;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Runtime introspection of assembled modules — used by the /_modules
 * dashboard and the adaptive home page. Answers:
 *   - is the ServiceProvider loaded?
 *   - did the migration actually create the table?
 *   - did the frontend ship a Pages/ dir?
 *   - what entry URLs (GET, non-/api) does the user click?
 *
 * Pure read-only. Cheap enough to call on every request in dev.
 */
class ModuleInspector
{
    public function __construct(private readonly ModuleRegistry $registry) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $descriptions = $this->loadDescriptions();
        $manifest = $this->assemblerManifest();

        $inspections = [];
        foreach ($this->registry->all() as $code => $module) {
            $inspections[] = $this->inspect($code, $module, $descriptions[$code] ?? null);
        }
        usort($inspections, fn ($a, $b) => strcmp($a['code'], $b['code']));

        return [
            'modules'      => $inspections,
            'preset'       => $manifest['preset']  ?? null,
            'website_type' => $manifest['preset_config']['website_type'] ?? null,
            'generated_at' => $manifest['generated_at'] ?? null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->all()['modules'] as $m) {
            foreach ($m['entries'] as $e) {
                $entries[] = $e + ['module' => $m['code'], 'module_label' => $m['label']];
            }
        }

        return $entries;
    }

    private function inspect(string $code, ModuleContract $module, ?string $desc): array
    {
        // $module->migrations() already returns absolute paths (Module.php
        // prepends its base dir); don't double-prefix.
        $tables = $this->scanTables($module->migrations());

        return [
            'code'            => $code,
            'label'           => $desc ?? $code,
            'version'         => $module->version(),
            'loaded'          => true, // if we got here from the registry, the SP ran
            'log_only'        => $module->isLogOnly(),
            'dependencies'    => $module->dependencies(),
            'declared_routes' => $module->routes(),
            'tables'          => array_map(fn ($t) => [
                'name'    => $t,
                'present' => Schema::hasTable($t),
            ], $tables),
            'pages'           => $this->scanPages($code),
            'routes'          => $runtimeRoutes = $this->scanRoutes($code, $module),
            'entries'         => $this->scanEntryUrls($code, $runtimeRoutes, $module),
        ];
    }

    /** @return array<int, string> */
    private function scanTables(array $migrationFiles): array
    {
        $tables = [];
        foreach ($migrationFiles as $path) {
            if (! is_file($path)) {
                continue;
            }
            $contents = file_get_contents($path);
            if (preg_match_all("/Schema::create\\(\\s*['\"]([a-z0-9_]+)['\"]/i", $contents, $m)) {
                foreach ($m[1] as $t) {
                    $tables[$t] = true;
                }
            }
        }

        return array_keys($tables);
    }

    /** @return array<int, string> */
    private function scanPages(string $code): array
    {
        $base = base_path('modules/'.$code.'/resources/js/Pages');
        if (! is_dir($base)) {
            return [];
        }
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.jsx')) {
                $rel = substr($f->getPathname(), strlen($base) + 1, -4);
                $out[] = str_replace(DIRECTORY_SEPARATOR, '/', $rel);
            }
        }
        sort($out);

        return $out;
    }

    /**
     * Routes registered at runtime that belong to this module. Detection is
     * "registered from a file under modules/<code>/" via the route action's
     * file (closures) or controller class (namespaced).
     *
     * @return array<int, array{method:string,uri:string,name:?string}>
     */
    private function scanRoutes(string $code, ModuleContract $module): array
    {
        $needle = DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR.$code.DIRECTORY_SEPARATOR;
        $matched = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var RoutingRoute $route */
            if (! $this->routeBelongsTo($route, $code, $needle)) {
                continue;
            }
            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }
                $matched[] = [
                    'method' => $method,
                    'uri'    => '/'.$route->uri(),
                    'name'   => $route->getName(),
                ];
                break;
            }
        }

        return $matched;
    }

    /** Public so ArchitectureInspector can reuse the ownership rule. */
    public static function routeBelongsToModule(RoutingRoute $route, string $code): bool
    {
        $needle = DIRECTORY_SEPARATOR.'modules'.DIRECTORY_SEPARATOR.$code.DIRECTORY_SEPARATOR;
        $action = $route->getAction();
        if (isset($action['uses']) && $action['uses'] instanceof \Closure) {
            $ref = new \ReflectionFunction($action['uses']);

            return is_string($ref->getFileName()) && str_contains($ref->getFileName(), $needle);
        }
        $controller = $route->getControllerClass();
        if ($controller) {
            try {
                $ref = new \ReflectionClass($controller);
                $file = $ref->getFileName();

                return is_string($file) && str_contains($file, $needle);
            } catch (\Throwable) {
                // fallthrough
            }
        }

        return false;
    }

    private function routeBelongsTo(RoutingRoute $route, string $code, string $needle): bool
    {
        // Closures: check file path where the Closure was defined.
        $action = $route->getAction();
        if (isset($action['uses']) && $action['uses'] instanceof \Closure) {
            $ref = new \ReflectionFunction($action['uses']);
            return is_string($ref->getFileName()) && str_contains($ref->getFileName(), $needle);
        }
        // Controllers: namespace starts with Modules\<Code-studly> OR the
        // controller file sits inside modules/<code>/.
        $controller = $route->getControllerClass();
        if ($controller) {
            try {
                $ref = new \ReflectionClass($controller);
                $file = $ref->getFileName();

                return is_string($file) && str_contains($file, $needle);
            } catch (\Throwable) {
                // fallthrough
            }
        }

        return false;
    }

    /**
     * Entry URLs = runtime-registered GETs that are user-visible (not /api,
     * not parameterized). Uses actual registered routes so modules can ship
     * pages via routes/web.php without re-declaring them in module.json.
     */
    private function scanEntryUrls(string $code, array $runtimeRoutes, ModuleContract $module): array
    {
        $out = [];
        foreach ($runtimeRoutes as $r) {
            if ($r['method'] !== 'GET') {
                continue;
            }
            if (str_starts_with($r['uri'], '/api')) {
                continue;
            }
            if (str_contains($r['uri'], '{')) {
                continue;
            }
            $out[] = ['method' => 'GET', 'path' => $r['uri']];
        }

        return $out;
    }

    private function loadDescriptions(): array
    {
        $path = base_path('assembler/module-descriptions.json');

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?? []) : [];
    }

    private function assemblerManifest(): array
    {
        $path = base_path('.assembler-manifest.json');

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?? []) : [];
    }
}
