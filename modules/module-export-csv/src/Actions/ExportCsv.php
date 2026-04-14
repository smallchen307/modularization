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
     */
    public function handle(ResourceManifest $manifest, Request $request): StreamedResponse
    {
        $qf = QueryFilter::fromRequest($request, 10000);

        // id always first, then fillable fields
        $fillable = $manifest->fillable();
        $columns  = array_unique(array_merge(['id'], $fillable));

        $query = $manifest->model()->newQuery();
        $query = $qf->apply($query, [
            'searchable'  => $manifest->searchable(),
            'sortable'    => $manifest->sortable(),
            'filterable'  => $manifest->filterable(),
            'defaultSort' => $manifest->defaultSort,
        ]);

        $filename = $manifest->resourceKey.'-'.now()->format('Ymd_His').'.csv';

        return response()->stream(function () use ($query, $columns) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Header row
            fputcsv($handle, $columns);

            // Stream rows in chunks to avoid OOM
            $query->chunkById(500, function ($chunk) use ($handle, $columns) {
                foreach ($chunk as $row) {
                    $line = [];
                    foreach ($columns as $col) {
                        $line[] = $row->$col ?? '';
                    }
                    fputcsv($handle, $line);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Accel-Buffering'   => 'no',
        ]);
    }
}
