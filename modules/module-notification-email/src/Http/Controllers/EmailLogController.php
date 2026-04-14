<?php

namespace Modules\Email\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Email\Models\EmailLog;

class EmailLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = EmailLog::query();

        $qf->apply($query, [
            'searchable'  => ['to', 'subject', 'template_slug'],
            'sortable'    => ['id', 'created_at', 'status', 'sent_at'],
            'filterable'  => ['status', 'template_slug'],
            'defaultSort' => [['field' => 'id', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }
}
