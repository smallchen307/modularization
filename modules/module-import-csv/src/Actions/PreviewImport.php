<?php

namespace Modules\Import\Actions;

use Modules\Crud\ResourceManifest;
use Modules\Import\Services\CsvParser;

/**
 * Dry-run: parse CSV, map headers to manifest fillable fields, validate a sample.
 * Nothing is written to the database.
 */
class PreviewImport
{
    private const PREVIEW_ROWS = 10;

    public function __construct(private readonly CsvParser $parser) {}

    /**
     * Return preview data for the given CSV file against the manifest.
     *
     * @return array{
     *     headers: list<string>,
     *     mapping: list<array{csv_column:string, model_field:string|null, matched:bool, sample_values:list<string>}>,
     *     total_rows: int,
     *     validation_preview: list<array{row_index:int, data:array, errors:array}>
     * }
     */
    public function handle(ResourceManifest $manifest, string $filePath): array
    {
        $parsed    = $this->parser->parse($filePath);
        $headers   = $parsed['headers'];
        $rows      = $parsed['rows'];
        $fillable  = $manifest->fillable();
        $rules     = $manifest->rules();

        $mapping = [];
        foreach ($headers as $col) {
            $modelField = in_array($col, $fillable, true) ? $col : null;

            // Collect up to 3 distinct non-empty sample values for this column
            $colIndex = array_search($col, $headers, true);
            $samples  = [];
            foreach ($rows as $row) {
                $v = $row[$colIndex] ?? '';
                if ($v !== '' && ! in_array($v, $samples, true)) {
                    $samples[] = $v;
                }
                if (count($samples) >= 3) {
                    break;
                }
            }

            $mapping[] = [
                'csv_column'   => $col,
                'model_field'  => $modelField,
                'matched'      => $modelField !== null,
                'sample_values' => $samples,
            ];
        }

        // Build a lookup of csv_column → model_field for validation
        $colToField = [];
        foreach ($mapping as $m) {
            if ($m['matched']) {
                $colToField[$m['csv_column']] = $m['model_field'];
            }
        }

        $validationPreview = [];
        $previewSlice      = array_slice($rows, 0, self::PREVIEW_ROWS);

        foreach ($previewSlice as $i => $row) {
            $data   = $this->rowToData($headers, $row, $colToField);
            $errors = $this->validateRow($data, $rules);

            $validationPreview[] = [
                'row_index' => $i + 1,
                'data'      => $data,
                'errors'    => $errors,
            ];
        }

        return [
            'headers'            => $headers,
            'mapping'            => $mapping,
            'total_rows'         => count($rows),
            'validation_preview' => $validationPreview,
        ];
    }

    /**
     * Convert a CSV row array into a key-value map using only matched columns.
     *
     * @param  list<string>          $headers
     * @param  list<string>          $row
     * @param  array<string,string>  $colToField  csv_column → model_field
     */
    private function rowToData(array $headers, array $row, array $colToField): array
    {
        $data = [];
        foreach ($headers as $idx => $col) {
            if (isset($colToField[$col])) {
                $data[$colToField[$col]] = $row[$idx] ?? '';
            }
        }
        return $data;
    }

    /**
     * Run Laravel-style validation on a single row's data.
     *
     * @return array<string, list<string>>  field → error messages (empty if valid)
     */
    private function validateRow(array $data, array $rules): array
    {
        $validator = validator($data, $rules);
        if ($validator->passes()) {
            return [];
        }
        return $validator->errors()->toArray();
    }
}
