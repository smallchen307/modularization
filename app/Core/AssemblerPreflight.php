<?php

namespace App\Core;

use Composer\Semver\Semver;
use JsonSchema\Validator;

/**
 * Runs the 9-check Assembler Pre-flight (spec Ch.34.7) against a directory
 * of module.json files. Adds the three checks the in-memory ModuleRegistry
 * does not cover: JSON Schema (#1), migration table conflicts (#5), and
 * Taiwan compliance (#8).
 *
 * Use from the assembler:preflight artisan command or tests.
 */
class AssemblerPreflight
{
    /** @var array<string, array<string, mixed>> code => raw manifest */
    private array $manifests = [];

    /** @var array<int, array{check:int, code:string, message:string}> */
    private array $errors = [];

    public function __construct(
        private readonly string $modulesDir,
        private readonly string $schemaPath,
        private readonly string $coreVersion = ModuleRegistry::CORE_VERSION,
        private readonly string $region = 'TW',
    ) {}

    /**
     * Run all 9 checks. Returns structured result.
     *
     * @return array{passed:bool, errors:array<int, array{check:int, code:string, message:string}>, modules:array<int, string>}
     */
    public function run(): array
    {
        $this->errors = [];
        $this->loadManifests();

        // #1 runs during loadManifests; remaining checks require registry data.
        $registry = $this->buildRegistryFromManifests();

        $this->runRegistryChecks($registry);
        $this->checkMigrationTableConflicts();
        $this->checkI18nNamespaceConflicts();
        $this->checkTaiwanCompliance();

        return [
            'passed' => empty($this->errors),
            'errors' => array_values($this->errors),
            'modules' => array_keys($this->manifests),
        ];
    }

    private function loadManifests(): void
    {
        $validator = new Validator;
        $schema = json_decode(file_get_contents($this->schemaPath));

        foreach (glob($this->modulesDir.'/*/module.json') as $path) {
            $raw = file_get_contents($path);
            $data = json_decode($raw);

            if ($data === null) {
                $this->errors[] = [
                    'check' => 1,
                    'code' => 'SCHEMA_INVALID',
                    'message' => basename(dirname($path)).': module.json is not valid JSON',
                ];
                continue;
            }

            $validator->reset();
            $validator->validate($data, $schema);

            $manifest = json_decode($raw, true);
            $code = $manifest['code'] ?? basename(dirname($path));

            if (! $validator->isValid()) {
                foreach ($validator->getErrors() as $err) {
                    $this->errors[] = [
                        'check' => 1,
                        'code' => 'SCHEMA_INVALID',
                        'message' => "{$code}: [{$err['property']}] {$err['message']}",
                    ];
                }

                continue;
            }

            $this->manifests[$code] = $manifest;
        }
    }

    private function buildRegistryFromManifests(): ModuleRegistry
    {
        $registry = new ModuleRegistry;

        foreach ($this->manifests as $code => $manifest) {
            $registry->register(new ManifestModule($manifest));
        }

        return $registry;
    }

    /** Runs checks #2, #3, #4, #6, #9 via ModuleRegistry. */
    private function runRegistryChecks(ModuleRegistry $registry): void
    {
        foreach ($registry->preflight() as $message) {
            [$checkId, $errCode] = $this->classifyRegistryError($message);
            $this->errors[] = [
                'check' => $checkId,
                'code' => $errCode,
                'message' => $message,
            ];
        }
    }

    /**
     * Crude classification of registry errors back to check numbers — the
     * registry returns strings so we pattern-match. Good enough for the
     * structured CLI output.
     */
    private function classifyRegistryError(string $msg): array
    {
        return match (true) {
            str_contains($msg, 'Circular dependency')       => [2, 'CIRCULAR_DEPENDENCY'],
            str_contains($msg, 'depends on')                 => [2, 'MISSING_DEPENDENCY'],
            str_contains($msg, 'Event cycle')                => [3, 'EVENT_CYCLE'],
            str_contains($msg, 'log-only but emits')         => [3, 'LOG_ONLY_VIOLATION'],
            str_contains($msg, 'Permission')                 => [4, 'PERMISSION_CONFLICT'],
            str_contains($msg, 'Route ')                     => [6, 'ROUTE_CONFLICT'],
            str_contains($msg, 'requires core')              => [9, 'VERSION_INCOMPATIBLE'],
            str_contains($msg, 'conflicts with')             => [0, 'MODULE_CONFLICT'],
            default                                           => [0, 'UNCLASSIFIED'],
        };
    }

    /** Ch.34.6: table names across all migration files must be unique. */
    private function checkMigrationTableConflicts(): void
    {
        $owners = [];
        foreach ($this->manifests as $code => $manifest) {
            foreach ($manifest['migrations'] ?? [] as $migrationPath) {
                $full = $this->modulesDir.'/'.$code.'/'.$migrationPath;
                if (! is_file($full)) {
                    continue;
                }
                $contents = $this->stripPhpComments(file_get_contents($full));
                if (preg_match_all("/Schema::create\\(\\s*['\"]([a-z0-9_]+)['\"]/i", $contents, $m)) {
                    foreach ($m[1] as $table) {
                        if (isset($owners[$table]) && $owners[$table] !== $code) {
                            $this->errors[] = [
                                'check' => 5,
                                'code' => 'TABLE_CONFLICT',
                                'message' => "Table '{$table}' created by both {$owners[$table]} and {$code}",
                            ];
                        } else {
                            $owners[$table] = $code;
                        }
                    }
                }
            }
        }
    }

    /**
     * Strip // and /* *&#47; comments so regex scans don't match commented-out
     * Schema::create calls. Crude — good enough for the migration-conflict check.
     */
    private function stripPhpComments(string $code): string
    {
        $code = preg_replace('!/\*.*?\*/!s', '', $code) ?? $code;
        $code = preg_replace('!//[^\n]*!', '', $code) ?? $code;

        return $code;
    }

    /**
     * Ch.34.7 item 7: i18n key namespaces across modules must be unique.
     * Source of truth: optional `i18n_namespace` (string or string[]) in module.json.
     * Modules that don't declare it are skipped — namespace conflict is only
     * meaningful for modules that explicitly claim one.
     */
    private function checkI18nNamespaceConflicts(): void
    {
        $owners = [];
        foreach ($this->manifests as $code => $manifest) {
            $ns = $manifest['i18n_namespace'] ?? null;
            if ($ns === null) {
                continue;
            }
            foreach ((array) $ns as $namespace) {
                if (isset($owners[$namespace]) && $owners[$namespace] !== $code) {
                    $this->errors[] = [
                        'check' => 7,
                        'code' => 'I18N_CONFLICT',
                        'message' => "i18n namespace '{$namespace}' claimed by both {$owners[$namespace]} and {$code}",
                    ];
                } else {
                    $owners[$namespace] = $code;
                }
            }
        }
    }

    /** Ch.34.7 item 8: commerce in TW region requires invoice + audit-log. */
    private function checkTaiwanCompliance(): void
    {
        if ($this->region !== 'TW') {
            return;
        }

        $has = fn (string $code) => isset($this->manifests[$code]);

        if ($has('module-commerce') && ! $has('module-invoice')) {
            $this->errors[] = [
                'check' => 8,
                'code' => 'COMPLIANCE_MISSING',
                'message' => 'module-commerce enabled for TW region but module-invoice is not installed (台灣電子發票合規要求)',
            ];
        }

        $pdpaRelevant = ['module-commerce', 'module-booking', 'module-form', 'module-auth'];
        $pdpaActive = array_filter($pdpaRelevant, $has);
        if (! empty($pdpaActive) && ! $has('module-audit-log')) {
            $this->errors[] = [
                'check' => 8,
                'code' => 'COMPLIANCE_MISSING',
                'message' => 'Personal-data modules ['.implode(',', $pdpaActive).'] installed for TW region but module-audit-log is not installed (個資法稽核要求)',
            ];
        }
    }
}
