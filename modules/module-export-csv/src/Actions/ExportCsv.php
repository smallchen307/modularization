<?php

namespace Modules\Export\Actions;

use App\Core\QueryFilter;
use Illuminate\Http\Request;
use Modules\Crud\ResourceManifest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportCsv
{
    /**
     * Stream CSV output for the given manifest with filter/sort/q applied.
     * BOM is prepended so Excel handles UTF-8 Chinese columns correctly.
     *
     * Uses Eloquent lazy() for memory-safe streaming while preserving the
     * user's sort order (chunkById cannot honour arbitrary sort). A stable
     * tiebreaker on id is appended so cursor pagination is deterministic.
     */
    public function handle(ResourceManifest $manifest, Request $request): StreamedResponse
    {
        $qf = QueryFilter::fromRequest($request, 10000);

        $fillable = $manifest->fillable();
        $columns = array_unique(array_merge(['id'], $fillable));

        $query = $manifest->model()->newQuery();
        $query = $qf->apply($query, [
            'searchable' => $manifest->searchable(),
            'sortable' => $manifest->sortable(),
            'filterable' => $manifest->filterable(),
            'defaultSort' => $manifest->defaultSort,
        ]);
        $query->orderBy($manifest->model()->getKeyName());

        $filename = $manifest->resourceKey.'-'.now()->format('Ymd_His').'.csv';

        return response()->stream(function () use ($query, $columns) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_map([$this, 'sanitizeCell'], $columns));

            foreach ($query->lazy(500) as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $line[] = $this->sanitizeCell((string) ($row->$col ?? ''));
                }
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * CSV injection mitigation: prepend single-quote to cells that would be
     * interpreted by Excel/Sheets as a formula.
     */
    private function sanitizeCell(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $first = $value[0];
        if ($first === '=' || $first === '+' || $first === '-' || $first === '@' || $first === "\t" || $first === "\r") {
            return "'".$value;
        }

        return $value;
    }
}
