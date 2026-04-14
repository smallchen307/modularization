<?php

namespace Modules\Import\Actions;

use App\Core\EventBus;
use Modules\Crud\ResourceManifest;
use Modules\Import\Models\ImportJob;
use Modules\Import\Services\CsvParser;
use Throwable;

/**
 * Execute the real import: parse CSV, validate each row, persist to the model,
 * record results in ImportJob, and emit domain events.
 */
class ConfirmImport
{
    public function __construct(private readonly CsvParser $parser) {}

    /**
     * Run the import synchronously and return the completed (or failed) ImportJob.
     */
    public function handle(ResourceManifest $manifest, string $filePath, ?int $importedBy): ImportJob
    {
        $job = ImportJob::create([
            'resource_key' => $manifest->resourceKey,
            'file_path'    => $filePath,
            'status'       => 'pending',
            'total_rows'   => 0,
            'success_rows' => 0,
            'failed_rows'  => 0,
            'errors'       => null,
            'imported_by'  => $importedBy,
            'started_at'   => now(),
        ]);

        try {
            $job->update(['status' => 'processing']);

            $parsed  = $this->parser->parse($filePath);
            $headers = $parsed['headers'];
            $rows    = $parsed['rows'];
            $fillable = $manifest->fillable();
            $rules   = $manifest->rules();

            // Map csv columns → model fields (only matched fillable columns)
            $colToField = [];
            foreach ($headers as $col) {
                if (in_array($col, $fillable, true)) {
                    $colToField[$col] = $col;
                }
            }

            $totalRows   = count($rows);
            $successRows = 0;
            $failedRows  = 0;
            $errors      = [];

            foreach ($rows as $rowIndex => $row) {
                $data = [];
                foreach ($headers as $idx => $col) {
                    if (isset($colToField[$col])) {
                        $data[$colToField[$col]] = $row[$idx] ?? '';
                    }
                }

                $validator = validator($data, $rules);

                if ($validator->fails()) {
                    $failedRows++;
                    $errors[] = [
                        'row_index'     => $rowIndex + 1,
                        'error_message' => implode('; ', $validator->errors()->all()),
                        'raw'           => $row,
                    ];
                    continue;
                }

                try {
                    $manifest->model()->newQuery()->create($data);
                    $successRows++;
                } catch (Throwable $e) {
                    $failedRows++;
                    $errors[] = [
                        'row_index'     => $rowIndex + 1,
                        'error_message' => $e->getMessage(),
                        'raw'           => $row,
                    ];
                }
            }

            $job->update([
                'status'       => 'completed',
                'total_rows'   => $totalRows,
                'success_rows' => $successRows,
                'failed_rows'  => $failedRows,
                'errors'       => empty($errors) ? null : $errors,
                'completed_at' => now(),
            ]);

            EventBus::emit('import.completed', [
                'job_id'       => $job->id,
                'resource_key' => $manifest->resourceKey,
                'success'      => $successRows,
                'failed'       => $failedRows,
            ]);

        } catch (Throwable $e) {
            $job->update([
                'status'       => 'failed',
                'completed_at' => now(),
                'errors'       => [['row_index' => 0, 'error_message' => $e->getMessage(), 'raw' => []]],
            ]);

            EventBus::emit('import.failed', [
                'job_id'       => $job->id,
                'resource_key' => $manifest->resourceKey,
                'error'        => $e->getMessage(),
            ]);
        }

        return $job->fresh();
    }
}
