<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * 跑 .assembler-manifest.json.preset_config.seeders 裡所有非 planned 的
 * seeder。--bootstrap 走完 make-admin 後自動呼叫；亦可手動單獨呼叫。
 *
 *   php artisan preset:seed
 *   php artisan preset:seed --dry-run
 */
class PresetSeedCommand extends Command
{
    protected $signature = 'preset:seed {--dry-run : 只列出會跑哪些 seeder，不執行}';

    protected $description = '依 preset_config 跑這個 assembled 專案的 sample seeder';

    public function handle(): int
    {
        $manifest = base_path('.assembler-manifest.json');
        if (! is_file($manifest)) {
            $this->warn('.assembler-manifest.json 不存在 — 看起來不是 assembled 專案。');

            return self::SUCCESS;
        }

        $config = json_decode(file_get_contents($manifest), true);
        $seeders = $config['preset_config']['seeders'] ?? [];

        if (empty($seeders)) {
            $this->info('preset_config.seeders 為空 — 沒事可做。');

            return self::SUCCESS;
        }

        $ran = 0;
        $skipped = 0;
        foreach ($seeders as $entry) {
            if ($entry['planned'] ?? false) {
                $this->line("  ⊘ 跳過 (planned): {$entry['class']}  — {$entry['creates']}");
                $skipped++;
                continue;
            }
            if (! class_exists($entry['class'])) {
                $this->error("  ✗ 找不到 class: {$entry['class']}  — 該標 planned 或補實作");

                return self::FAILURE;
            }
            if ($this->option('dry-run')) {
                $this->line("  → 會跑: {$entry['class']}  — {$entry['creates']}");
                continue;
            }
            $this->line("  ▸ {$entry['class']}  — {$entry['creates']}");
            $this->call('db:seed', ['--class' => $entry['class'], '--force' => true]);
            $ran++;
        }

        $this->newLine();
        $this->info($this->option('dry-run')
            ? "Dry run: ".(count($seeders) - $skipped)." live seeder(s) would run, {$skipped} skipped (planned)."
            : "✅ {$ran} seeder(s) executed, {$skipped} skipped (planned).");

        return self::SUCCESS;
    }
}
