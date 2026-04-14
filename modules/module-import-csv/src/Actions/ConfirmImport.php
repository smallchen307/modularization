<?php

namespace Modules\Import\Actions;

use App\Core\EventBus;
use Illuminate\Support\Facades\Log;
use Modules\Crud\ResourceManifest;
use Modules\Import\Models\ImportJob;
use Modules\Import\Services\CsvParser;
use Throwable;

class ConfirmImport
{
    /** Cap on persisted error rows so a 100k bad file does not blow up the JSON column. */
    private const MAX_STORED_ERRORS = 200;

    /** Per-message length cap for the same reason. */
    private const MAX_MESSAGE_LENGTH = 500;

    public function __construct(private readonly CsvParser $parser) {}

    public function handle(ResourceManifest $manifest, string $filePath, ?int $importedBy): ImportJob
    {
        $job = ImportJob::create([
            'resource_key' => $manifest->resourceKey,
            'file_path' => $filePath,
            'status' => 'pending',
            'total_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
            'errors' => null,
            'imported_by' => $importedBy,
            'started_at' => now(),
        ]);

        try {
            $job->update(['status' => 'processing']);

            $parsed = $this->parser->parse($filePath);
            $headers = $parsed['headers'];
            $rows = $parsed['rows'];
            $fillable = $manifest->fillable();
            $rules = $manifest->rules();

            $colToField = [];
            foreach ($headers as $col) {
                if (in_array($col, $fillable, true)) {
                    $colToField[$col] = $col;
                }
            }

            $totalRows = count($rows);
            $successRows = 0;
            $failedRows = 0;
            $errors = [];

            foreach ($rows as $rowIndex => $row) {
                $data = [];
                foreach ($headers as $idx => $col) {
                    if (isset($colToField[$col])) {
                        $data[$colToField[$col]] = $this->sanitizeFormulaCell($row[$idx] ?? '');
                    }
                }

                $validator = validator($data, $rules);

                if ($validator->fails()) {
                    $failedRows++;
                    $this->appendError($errors, $rowIndex + 1, 'VALIDATION_FAILED', implode('; ', $validator->errors()->all()));
                    continue;
                }

                try {
                    $manifest->model()->newQuery()->create($data);
                    $successRows++;
                } catch (Throwable $e) {
                    $failedRows++;
                    Log::warning('[import] row create failed', [
                        'job_id' => $job->id,
                        'row' => $rowIndex + 1,
                        'error' => $e->getMessage(),
                    ]);
                    // Surface a stable code only — never persist raw exception text.
                    $this->appendError($errors, $rowIndex + 1, 'PERSIST_FAILED', 'Row could not be persisted.');
                }
            }

            $job->update([
                'status' => 'completed',
                'total_rows' => $totalRows,
                'success_rows' => $successRows,
                'failed_rows' => $failedRows,
                'errors' => empty($errors) ? null : $errors,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('[import] confirm failed', [
                'job_id' => $job->id,
                'error' => $e->getMessage(),
            ]);

            $job->update([
                'status' => 'failed',
                'completed_at' => now(),
                'errors' => [['row_index' => 0, 'error_code' => 'IMPORT_FAILED', 'error_summary' => 'Import aborted due to internal error.']],
            ]);
        }

        // Emit events outside the persistence try/catch so a misbehaving
        // listener cannot rewrite a completed job back to failed.
        try {
            $fresh = $job->fresh();
            if ($fresh->status === 'completed') {
                EventBus::emit('import.completed', [
                    'job_id' => $fresh->id,
                    'resource_key' => $manifest->resourceKey,
                    'success' => $fresh->success_rows,
                    'failed' => $fresh->failed_rows,
                ]);
            } else {
                EventBus::emit('import.failed', [
                    'job_id' => $fresh->id,
                    'resource_key' => $manifest->resourceKey,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('[import] event listener failure', ['error' => $e->getMessage()]);
        }

        return $job->fresh();
    }

    /**
     * Excel/Sheets formula injection mitigation: prefix dangerous leading
     * chars with single quote so the cell stays as text everywhere it lands.
     */
    private function sanitizeFormulaCell(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $first = $value[0];
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function appendError(array &$errors, int $rowIndex, string $code, string $summary): void
    {
        if (count($errors) >= self::MAX_STORED_ERRORS) {
            return;
        }

        $errors[] = [
            'row_index' => $rowIndex,
            'error_code' => $code,
            'error_summary' => mb_substr($summary, 0, self::MAX_MESSAGE_LENGTH),
        ];
    }
}
