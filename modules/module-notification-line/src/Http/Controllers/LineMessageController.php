<?php

namespace Modules\Line\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Line\Models\LineMessage;

class LineMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = LineMessage::query();

        $qf->apply($query, [
            'searchable'  => ['recipient_line_id', 'message'],
            'sortable'    => ['id', 'created_at', 'status', 'sent_at'],
            'filterable'  => ['status', 'recipient_user_id'],
            'defaultSort' => [['field' => 'id', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }
}
