<?php

namespace Modules\MessageLog\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\MessageLog\Actions\RetryMessage;
use Modules\MessageLog\Models\MessageLog;

class MessageLogController extends Controller
{
    public function __construct(
        private readonly RetryMessage $retryMessage,
    ) {}

    /**
     * List message logs with optional filtering by channel, status, recipient.
     */
    public function index(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = MessageLog::query();

        $qf->apply($query, [
            'searchable'  => ['recipient', 'template_key', 'subject'],
            'sortable'    => ['id', 'created_at', 'status', 'channel', 'sent_at'],
            'filterable'  => ['channel', 'status', 'template_key'],
            'defaultSort' => [['field' => 'id', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    /**
     * Retry a previously failed or sent message.
     */
    public function retry(Request $request, int $id): JsonResponse
    {
        try {
            $log = $this->retryMessage->execute($id);
        } catch (DomainException $e) {
            return ApiResponse::error($e->errorCode, $e->getMessage(), $e->httpStatus);
        }

        return ApiResponse::ok(['log' => $log->toArray()]);
    }
}
