<?php

namespace App\Console\Commands;

use App\Core\AssemblerPreflight;
use Illuminate\Console\Command;

class AssemblerPreflightCommand extends Command
{
    protected $signature = 'assembler:preflight
        {--json : Emit machine-readable JSON instead of human text}
        {--region=TW : Region for compliance checks (TW, US, ...)}
        {--modules-dir= : Override modules directory (defaults to base_path("modules"))}';

    protected $description = 'Run the 9 Ch.34.7 pre-flight checks against installed module.json manifests.';

    public function handle(): int
    {
        $modulesDir = $this->option('modules-dir') ?: base_path('modules');
        $schemaPath = base_path('schemas/module.schema.json');

        $preflight = new AssemblerPreflight(
            modulesDir: $modulesDir,
            schemaPath: $schemaPath,
            region: $this->option('region'),
        );

        $result = $preflight->run();

        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $result['passed'] ? self::SUCCESS : self::FAILURE;
        }

        $this->renderHuman($result);

        return $result['passed'] ? self::SUCCESS : self::FAILURE;
    }

    private function renderHuman(array $result): void
    {
        $modules = count($result['modules']);
        $this->info("Scanned {$modules} module(s).");

        if ($result['passed']) {
            $this->info('PRE-FLIGHT PASSED ✅');

            return;
        }

        $count = count($result['errors']);
        $this->error("PRE-FLIGHT FAILED ({$count} error".($count === 1 ? '' : 's').'):');
        $this->newLine();

        foreach ($result['errors'] as $err) {
            $this->line("  [{$err['check']}] {$err['code']}: {$err['message']}");
        }

        $this->newLine();
        $this->comment('Resolve these issues and run pre-flight again.');
    }
}
