<?php

namespace Modules\AuditLog\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AuditLog\Models\AuditLog;

class AuditLogController extends Controller
{
    /**
     * List audit logs with optional filtering.
     * Supports filter[resource_type], filter[action], filter[user_id], filter[event_name].
     */
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = AuditLog::query();

        $qf->apply($query, [
            'searchable'  => ['resource_type', 'event_name'],
            'sortable'    => ['id', 'created_at', 'action', 'resource_type', 'event_name'],
            'filterable'  => ['action', 'resource_type', 'resource_id', 'user_id', 'event_name'],
            'defaultSort' => [['field' => 'id', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }
}
