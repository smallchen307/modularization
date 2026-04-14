<?php

namespace Modules\Import\Services;

use RuntimeException;

/**
 * Parses a CSV file into headers + rows.
 * Handles UTF-8 BOM so Excel-exported files work without re-encoding.
 */
class CsvParser
{
    /**
     * Read a CSV file and return ['headers' => [...], 'rows' => [[...], ...]].
     *
     * @throws RuntimeException if the file cannot be opened.
     */
    public function parse(string $filePath): array
    {
        $handle = @fopen($filePath, 'r');

        if ($handle === false) {
            throw new RuntimeException("Cannot open CSV file: {$filePath}");
        }

        try {
            // Strip UTF-8 BOM (\xEF\xBB\xBF) from the first bytes of the stream
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                // Not a BOM — rewind so the first 3 bytes are re-read as CSV content
                rewind($handle);
            }

            $headers = null;
            $rows    = [];

            while (($fields = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                // Skip rows where fgetcsv returns [null] (blank line)
                if ($fields === [null]) {
                    continue;
                }

                if ($headers === null) {
                    // Trim whitespace that Excel sometimes inserts in header cells
                    $headers = array_map('trim', $fields);
                    continue;
                }

                // Pad short rows so every row has the same column count as the header
                $padded = array_pad($fields, count($headers), '');
                $rows[] = array_slice($padded, 0, count($headers));
            }

            return [
                'headers' => $headers ?? [],
                'rows'    => $rows,
            ];
        } finally {
            fclose($handle);
        }
    }
}
