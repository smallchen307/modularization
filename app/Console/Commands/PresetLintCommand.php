<?php

namespace App\Console\Commands;

use App\Core\ArchitectureInspector;
use Illuminate\Console\Command;

/**
 * CI-friendly preset drift check.
 *
 *   php artisan preset:lint                      # 檢查所有 preset
 *   php artisan preset:lint --preset=brand-site  # 單一 preset
 *   php artisan preset:lint --json               # CI 輸出
 *
 * Fails with exit 1 if any preset 宣稱 live 的 admin/public/managed entry
 * 在實際 Laravel route table 找不到 (或 seeder class autoload 缺)。
 * 這是 Sprint A `planned=true` 機制的自動 guardrail，讓 drift 進 main
 * 前就被 CI 擋下。
 */
class PresetLintCommand extends Command
{
    protected $signature = 'preset:lint
        {--preset= : 只檢查這個 preset}
        {--json : JSON 輸出（給 CI 用）}';

    protected $description = '檢查 assembler preset 的 live entries / seeders 是否都對得上實際 registered routes / classes';

    public function handle(ArchitectureInspector $inspector): int
    {
        $dir = base_path('assembler/presets');
        if (! is_dir($dir)) {
            $this->error("Preset dir not found: {$dir}");

            return self::FAILURE;
        }

        $only = $this->option('preset');
        $results = [];
        $totalDrift = 0;

        foreach (glob($dir.'/*.json') as $path) {
            $name = basename($path, '.json');
            if ($only && $name !== $only) {
                continue;
            }
            $config = json_decode(file_get_contents($path), true);
            // Critical: restrict live routes to those owned by THIS preset's
            // modules (+ framework paths). Otherwise running this command
            // inside the registry lets a preset "pass" by borrowing routes
            // from sibling modules not in its own `modules[]`.
            $modules = $config['modules'] ?? null;
            $liveRoutes = $inspector->liveGetRoutes($modules);
            $drift = $inspector->detectDrift($config, $liveRoutes, $modules);
            $totalDrift += count($drift);
            $results[$name] = [
                'drift'  => $drift,
                'planned' => $this->countPlanned($config),
            ];
        }

        if ($this->option('json')) {
            $this->line(json_encode([
                'passed' => $totalDrift === 0,
                'total_drift' => $totalDrift,
                'presets' => $results,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $totalDrift === 0 ? self::SUCCESS : self::FAILURE;
        }

        foreach ($results as $name => $info) {
            $count = count($info['drift']);
            $tag = $count === 0 ? '<info>✓ clean</info>' : "<fg=red>✗ {$count} drift</>";
            $this->line(sprintf('  %s  %-18s  planned=%d', $tag, $name, $info['planned']));
            foreach ($info['drift'] as $d) {
                $this->line("      · [{$d['field']}] <fg=red>{$d['path']}</>  {$d['message']}");
            }
        }

        $this->newLine();
        if ($totalDrift === 0) {
            $this->info('PRESET-LINT PASSED ✅');

            return self::SUCCESS;
        }
        $this->error("PRESET-LINT FAILED ({$totalDrift} drift — 把這些 entry 標 planned=true 或補 controller/seeder)");

        return self::FAILURE;
    }

    private function countPlanned(array $config): int
    {
        $n = 0;
        foreach (['admin_entries', 'public_entries', 'managed_objects', 'seeders', 'acceptance'] as $field) {
            foreach ($config[$field] ?? [] as $item) {
                if (($item['planned'] ?? false) === true) {
                    $n++;
                }
            }
        }

        return $n;
    }
}
