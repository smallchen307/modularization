<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Builder Web 控制台 — Phase 2 主要人機互動入口。
 *
 * 所有組裝邏輯都 shell_exec bin/assembler（共用 CLI 核心），
 * 這裡只是把 preset metadata 餵給前端 + 接收 build 請求。
 *
 * Routes: /__builder（GET / POST，dev-only）
 */
class BuilderController extends Controller
{
    /** Step 1-5 多步驟 wizard 全在同一個 Inertia page 內做 client-side routing */
    public function index(): InertiaResponse
    {
        return Inertia::render('Builder/Index', [
            'presets'      => $this->loadPresets(),
            'catalog'      => $this->loadCatalog(),
            'descriptions' => $this->loadDescriptions(),
        ]);
    }

    /** Step 3 即時依賴解析 — 前端每勾/去勾就 POST 一次 */
    public function resolve(Request $request): JsonResponse
    {
        $modules = $request->input('modules', []);
        $catalog = $this->loadCatalog();

        $resolved = [];
        $errors = [];
        try {
            $resolved = $this->resolveDeps($modules, $catalog);
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $added = array_values(array_diff($resolved, $modules));

        return response()->json([
            'resolved' => $resolved,
            'auto_added' => $added,
            'total' => count($resolved),
            'errors' => $errors,
        ]);
    }

    /** Step 5 建立專案 — 呼叫 bin/assembler new */
    public function build(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preset'   => 'nullable|string|max:50',
            'modules'  => 'nullable|array',
            'modules.*'=> 'string|max:100',
            'path'     => 'required|string|max:500',
            'name'     => 'required|string|max:100',
            'bootstrap'=> 'boolean',
            'admin_email'    => 'nullable|email|max:255',
            'admin_password' => 'nullable|string|min:8|max:255',
        ]);

        $target = $validated['path'];
        if (! str_starts_with($target, '/')) {
            $target = base_path('../'.$target);
        }

        if (is_dir($target) && count(scandir($target)) > 2) {
            return response()->json(['ok' => false, 'error' => "目標 {$target} 已存在且不為空"], 422);
        }

        $assembler = base_path('bin/assembler');
        // Use the same PHP binary that's running this process — web server's
        // shell PATH may not include /opt/homebrew/bin or wherever php lives.
        $phpBin = PHP_BINARY ?: 'php';
        $args = [$phpBin, $assembler, 'new', $target, '--non-interactive'];

        if (! empty($validated['preset'])) {
            $args[] = '--preset='.$validated['preset'];
        } elseif (! empty($validated['modules'])) {
            $args[] = '--modules='.implode(',', $validated['modules']);
        }

        if ($validated['bootstrap'] ?? false) {
            $args[] = '--bootstrap';
        }
        if (! empty($validated['admin_email'])) {
            $args[] = '--admin-email='.$validated['admin_email'];
        }
        if (! empty($validated['admin_password'])) {
            $args[] = '--admin-password='.$validated['admin_password'];
        }

        $cmd = implode(' ', array_map('escapeshellarg', $args)).' 2>&1';

        // Ensure child process inherits a PATH that includes php/composer/npm/node
        // — the web server's default shell often has a minimal PATH.
        $env = [
            'PATH' => implode(':', array_filter([
                dirname(PHP_BINARY),
                '/opt/homebrew/bin',
                '/usr/local/bin',
                getenv('HOME').'/.nvm/versions/node/'.trim(shell_exec('node -v 2>/dev/null') ?: '').'/bin',
                getenv('PATH'),
            ])),
            'HOME' => getenv('HOME') ?: '/tmp',
            'COMPOSER_HOME' => getenv('COMPOSER_HOME') ?: getenv('HOME').'/.composer',
        ];

        $result = Process::timeout(600)->env($env)->run($cmd);

        return response()->json([
            'ok'     => $result->successful(),
            'output' => $result->output(),
            'exit'   => $result->exitCode(),
            'target' => $target,
        ]);
    }

    // ─── private helpers ───

    private function loadPresets(): array
    {
        $dir = base_path('assembler/presets');
        $out = [];
        foreach (glob($dir.'/*.json') as $path) {
            $name = basename($path, '.json');
            $data = json_decode(file_get_contents($path), true);
            $out[$name] = $data;
        }
        ksort($out);

        return $out;
    }

    private function loadCatalog(): array
    {
        $catalog = [];
        foreach (glob(base_path('modules/*/module.json')) as $path) {
            $m = json_decode(file_get_contents($path), true);
            $catalog[$m['code']] = $m;
        }
        ksort($catalog);

        return $catalog;
    }

    private function loadDescriptions(): array
    {
        $path = base_path('assembler/module-descriptions.json');

        return is_file($path) ? (json_decode(file_get_contents($path), true) ?? []) : [];
    }

    /** Same algorithm as bin/assembler resolve_deps — topological DFS */
    private function resolveDeps(array $requested, array $catalog): array
    {
        $resolved = [];
        $visiting = [];

        $visit = function (string $code) use (&$visit, &$resolved, &$visiting, $catalog): void {
            if (isset($resolved[$code])) {
                return;
            }
            if (isset($visiting[$code])) {
                throw new \RuntimeException("Circular dependency: {$code}");
            }
            if (! isset($catalog[$code])) {
                throw new \RuntimeException("Unknown module: {$code}");
            }
            $visiting[$code] = true;
            foreach ($catalog[$code]['depends'] ?? [] as $dep) {
                $visit($dep);
            }
            unset($visiting[$code]);
            $resolved[$code] = true;
        };

        foreach ($requested as $code) {
            $visit($code);
        }

        return array_keys($resolved);
    }
}
