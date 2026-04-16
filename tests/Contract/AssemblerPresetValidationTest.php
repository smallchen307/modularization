<?php

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;

/**
 * Tests for `bin/assembler` preset validation hard-fail paths:
 * - JSON Schema violations
 * - feature_packs.modules ⊆ modules subset invariant
 */
class AssemblerPresetValidationTest extends TestCase
{
    private string $sandbox;

    private string $presetDir;

    protected function setUp(): void
    {
        $this->sandbox = sys_get_temp_dir().'/assembler-test-'.uniqid();
        mkdir($this->sandbox);
        // Set up a fake presets dir, symlink schema + other presets in
        $this->presetDir = $this->sandbox.'/assembler/presets';
        mkdir($this->presetDir, 0777, true);
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->sandbox);
    }

    public function test_valid_preset_passes_subset_invariant(): void
    {
        $preset = [
            'website_type' => 'admin',
            'description'  => 'Valid test preset',
            'modules'      => ['module-auth', 'module-rbac-basic'],
            'feature_packs'=> [
                ['key' => 'admin-crud', 'label' => 'Admin CRUD', 'modules' => ['module-auth']],
            ],
            'managed_objects' => [],
            'admin_entries'   => [['path' => '/admin/login', 'label' => 'Login']],
            'public_entries'  => [['path' => '/login', 'label' => 'Login']],
            'seeders'         => [],
            'acceptance'      => [['step' => 'open /', 'expected' => 'home']],
        ];

        file_put_contents($this->presetDir.'/valid.json', json_encode($preset));

        // Run assembler `presets` command pointing at sandbox
        $result = $this->runAssembler('presets');
        $this->assertSame(0, $result['exit'], 'Valid preset should not fail: '.$result['output']);
        $this->assertStringContainsString('valid', $result['output']);
    }

    public function test_preset_with_feature_pack_extra_module_is_rejected(): void
    {
        $preset = [
            'website_type' => 'admin',
            'description'  => 'Invalid — pack lists module not in preset.modules',
            'modules'      => ['module-auth'],
            'feature_packs'=> [
                // module-commerce NOT in modules[] → subset violation
                ['key' => 'ecommerce', 'label' => 'E-commerce', 'modules' => ['module-commerce']],
            ],
            'managed_objects' => [],
            'admin_entries'   => [],
            'public_entries'  => [],
            'seeders'         => [],
            'acceptance'      => [['step' => 'x', 'expected' => 'y']],
        ];

        file_put_contents($this->presetDir.'/bad-subset.json', json_encode($preset));

        $result = $this->runAssembler('presets');
        $this->assertNotSame(0, $result['exit'], 'Subset violation should fail');
        $this->assertStringContainsString('subset invariant', strtolower($result['output'].' '.strtolower($result['output'])), 'Error must mention subset');
    }

    public function test_preset_missing_required_schema_field_is_rejected(): void
    {
        $preset = [
            'website_type' => 'admin',
            // missing description / modules / feature_packs / etc
        ];
        file_put_contents($this->presetDir.'/incomplete.json', json_encode($preset));

        $result = $this->runAssembler('presets');
        $this->assertNotSame(0, $result['exit'], 'Incomplete preset should fail schema');
        $this->assertStringContainsString('JSON Schema', $result['output']);
    }

    /**
     * @return array{exit:int, output:string}
     */
    private function runAssembler(string $command): array
    {
        // Use ASSEMBLER_PRESET_DIR env to point the real bin/assembler at our
        // sandbox presets. bin/assembler still loads its own bundled schemas
        // and vendor from the registry, but the preset JSON files under test
        // live in the sandbox.
        $registry = realpath(__DIR__.'/../..');
        $binPath = $registry.'/bin/assembler';
        $cmd = 'ASSEMBLER_PRESET_DIR='.escapeshellarg($this->presetDir)
             .' php '.escapeshellarg($binPath).' '.escapeshellarg($command).' 2>&1';
        $output = shell_exec($cmd.'; echo "EXIT:$?"');
        if (preg_match('/EXIT:(\d+)$/m', $output, $m)) {
            $exit = (int) $m[1];
            $output = preg_replace('/\nEXIT:\d+$/', '', $output);
        } else {
            $exit = -1;
        }

        return ['exit' => $exit, 'output' => $output];
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) return;
        foreach (scandir($dir) as $e) {
            if ($e === '.' || $e === '..') continue;
            $p = $dir.'/'.$e;
            if (is_link($p)) { @unlink($p); continue; }
            if (is_dir($p)) { $this->rrmdir($p); continue; }
            @unlink($p);
        }
        @rmdir($dir);
    }
}
