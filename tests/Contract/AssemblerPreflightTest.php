<?php

namespace Tests\Contract;

use App\Core\AssemblerPreflight;
use Tests\TestCase;

class AssemblerPreflightTest extends TestCase
{
    private string $tmpDir;

    private string $schema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = sys_get_temp_dir().'/preflight-'.uniqid();
        mkdir($this->tmpDir);
        $this->schema = base_path('schemas/module.schema.json');
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->tmpDir);
        parent::tearDown();
    }

    public function test_preflight_passes_for_minimal_valid_module(): void
    {
        $this->writeManifest('module-a', [
            'code' => 'module-a',
            'version' => '1.0.0',
            'requires_core_version' => '>=1.0.0',
            'depends' => [],
            'optional' => [],
            'conflicts' => [],
            'emits' => [],
            'listens' => new \stdClass,
            'permissions' => [],
            'routes' => [],
            'migrations' => [],
        ]);

        $result = $this->preflight()->run();

        $this->assertTrue($result['passed'], json_encode($result['errors']));
    }

    public function test_check1_schema_invalid_missing_required_field(): void
    {
        $this->writeManifest('module-a', [
            'code' => 'module-a',
            // missing version + rest
        ]);

        $result = $this->preflight()->run();

        $this->assertFalse($result['passed']);
        $this->assertSame(1, $result['errors'][0]['check']);
        $this->assertSame('SCHEMA_INVALID', $result['errors'][0]['code']);
    }

    public function test_check2_missing_dependency(): void
    {
        $this->writeMinimal('module-a', ['depends' => ['module-missing']]);

        $errors = $this->preflight()->run()['errors'];
        $this->assertContains(2, array_column($errors, 'check'));
    }

    public function test_check3_log_only_emits_is_rejected(): void
    {
        $this->writeMinimal('module-a', [
            'emits' => ['a.created'],
            'log_only' => true,
        ]);

        $errors = $this->preflight()->run()['errors'];
        $codes = array_column($errors, 'code');
        $this->assertContains('LOG_ONLY_VIOLATION', $codes);
    }

    public function test_check4_permission_conflict_on_write_action(): void
    {
        $this->writeMinimal('module-a', ['permissions' => ['orders:update']]);
        $this->writeMinimal('module-b', ['permissions' => ['orders:update']]);

        $errors = $this->preflight()->run()['errors'];
        $this->assertContains('PERMISSION_CONFLICT', array_column($errors, 'code'));
    }

    public function test_check5_migration_table_conflict(): void
    {
        $this->writeMinimal('module-a', [
            'migrations' => ['database/migrations/a.php'],
        ]);
        $this->writeMinimal('module-b', [
            'migrations' => ['database/migrations/b.php'],
        ]);
        @mkdir($this->tmpDir.'/module-a/database/migrations', 0777, true);
        @mkdir($this->tmpDir.'/module-b/database/migrations', 0777, true);
        file_put_contents($this->tmpDir.'/module-a/database/migrations/a.php', "<?php Schema::create('foo', fn(\$t) => 1);");
        file_put_contents($this->tmpDir.'/module-b/database/migrations/b.php', "<?php Schema::create('foo', fn(\$t) => 1);");

        $errors = $this->preflight()->run()['errors'];
        $this->assertContains('TABLE_CONFLICT', array_column($errors, 'code'));
    }

    public function test_check6_route_conflict(): void
    {
        $this->writeMinimal('module-a', [
            'routes' => [['method' => 'GET', 'path' => '/api/x']],
        ]);
        $this->writeMinimal('module-b', [
            'routes' => [['method' => 'GET', 'path' => '/api/x']],
        ]);

        $errors = $this->preflight()->run()['errors'];
        $this->assertContains('ROUTE_CONFLICT', array_column($errors, 'code'));
    }

    public function test_check8_tw_compliance_requires_invoice_when_commerce_present(): void
    {
        $this->writeMinimal('module-commerce');

        $errors = $this->preflight()->run()['errors'];
        $codes = array_column($errors, 'code');
        $this->assertContains('COMPLIANCE_MISSING', $codes);
    }

    public function test_check8_compliance_skipped_when_region_not_tw(): void
    {
        $this->writeMinimal('module-commerce');

        $errors = $this->preflight('US')->run()['errors'];
        $this->assertNotContains('COMPLIANCE_MISSING', array_column($errors, 'code'));
    }

    public function test_check9_version_incompatible(): void
    {
        $this->writeMinimal('module-a', ['requires_core_version' => '>=99.0.0']);

        $errors = $this->preflight()->run()['errors'];
        $this->assertContains('VERSION_INCOMPATIBLE', array_column($errors, 'code'));
    }

    public function test_check2_circular_dependency_detected(): void
    {
        $this->writeMinimal('module-a', ['depends' => ['module-b']]);
        $this->writeMinimal('module-b', ['depends' => ['module-a']]);

        $errors = $this->preflight('US')->run()['errors'];
        $this->assertContains('CIRCULAR_DEPENDENCY', array_column($errors, 'code'));
    }

    public function test_check3_event_cycle_detected(): void
    {
        $this->writeMinimal('module-a', [
            'listens' => ['order.paid' => ['invoice.pending']],
        ]);
        $this->writeMinimal('module-b', [
            'listens' => ['invoice.pending' => ['order.paid']],
        ]);

        $errors = $this->preflight('US')->run()['errors'];
        $this->assertContains('EVENT_CYCLE', array_column($errors, 'code'));
    }

    public function test_check7_i18n_namespace_conflict(): void
    {
        $this->writeMinimal('module-a', ['i18n_namespace' => 'common']);
        $this->writeMinimal('module-b', ['i18n_namespace' => 'common']);

        $errors = $this->preflight('US')->run()['errors'];
        $this->assertContains('I18N_CONFLICT', array_column($errors, 'code'));
    }

    public function test_check5_migration_ignores_commented_schema_create(): void
    {
        $this->writeMinimal('module-a', ['migrations' => ['database/migrations/a.php']]);
        $this->writeMinimal('module-b', ['migrations' => ['database/migrations/b.php']]);
        @mkdir($this->tmpDir.'/module-a/database/migrations', 0777, true);
        @mkdir($this->tmpDir.'/module-b/database/migrations', 0777, true);
        file_put_contents($this->tmpDir.'/module-a/database/migrations/a.php', "<?php Schema::create('realtable', fn(\$t) => 1);");
        file_put_contents($this->tmpDir.'/module-b/database/migrations/b.php', "<?php // Schema::create('realtable', ...);");

        $errors = $this->preflight('US')->run()['errors'];
        $this->assertNotContains('TABLE_CONFLICT', array_column($errors, 'code'));
    }

    public function test_artisan_command_exit_codes(): void
    {
        $this->writeMinimal('module-a');
        $this->artisan('assembler:preflight', [
            '--modules-dir' => $this->tmpDir,
            '--region' => 'US',
        ])->assertSuccessful();

        $this->writeMinimal('module-commerce');
        $this->artisan('assembler:preflight', [
            '--modules-dir' => $this->tmpDir,
            '--region' => 'TW',
        ])->assertFailed();
    }

    // ------------------------------ helpers ------------------------------

    private function preflight(string $region = 'TW'): AssemblerPreflight
    {
        return new AssemblerPreflight($this->tmpDir, $this->schema, region: $region);
    }

    private function writeMinimal(string $code, array $overrides = []): void
    {
        $this->writeManifest($code, array_merge([
            'code' => $code,
            'version' => '1.0.0',
            'requires_core_version' => '>=1.0.0',
            'depends' => [],
            'optional' => [],
            'conflicts' => [],
            'emits' => [],
            'listens' => new \stdClass,
            'permissions' => [],
            'routes' => [],
            'migrations' => [],
        ], $overrides));
    }

    private function writeManifest(string $code, array $manifest): void
    {
        $dir = $this->tmpDir.'/'.$code;
        @mkdir($dir, 0777, true);
        file_put_contents($dir.'/module.json', json_encode($manifest, JSON_UNESCAPED_UNICODE));
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $path = $dir.'/'.$f;
            is_dir($path) ? $this->rrmdir($path) : unlink($path);
        }
        rmdir($dir);
    }

}
