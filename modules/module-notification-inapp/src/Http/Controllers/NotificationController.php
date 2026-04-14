<?php

namespace Modules\Inapp\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Inapp\Actions\MarkAsRead;
use Modules\Inapp\Models\Notification;

class NotificationController extends Controller
{
    public function __construct(
        private readonly MarkAsRead $markAsRead,
    ) {}

    /**
     * GET /api/notifications
     * Returns the authenticated user's notifications.
     * Supports ?filter[unread]=1 to filter unread only.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $qf   = QueryFilter::fromRequest($request);

        $query = Notification::where('user_id', $user->id);

        // Handle custom unread filter before applying QueryFilter.
        $unreadFilter = $qf->filters['unread'] ?? null;
        if ($unreadFilter === '1' || $unreadFilter === 1 || $unreadFilter === true) {
            $query->whereNull('read_at');
        }

        $qf->apply($query, [
            'sortable'    => ['id', 'created_at'],
            'defaultSort' => [['field' => 'created_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    /**
     * PUT /api/notifications/{id}/read
     * Marks a single notification as read; returns 403 if it belongs to another user.
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        try {
            $notification = $this->markAsRead->execute($id, $request->user()->id);
        } catch (DomainException $e) {
            return ApiResponse::error($e->errorCode, $e->getMessage(), $e->httpStatus);
        }

        return ApiResponse::ok(['item' => $notification]);
    }

    /**
     * PUT /api/notifications/read-all
     * Marks all notifications for the authenticated user as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = $this->markAsRead->markAllForUser($request->user()->id);

        return ApiResponse::ok(['updated' => $updated]);
    }

    /**
     * GET /api/notifications/unread-count
     * Returns the count of unread notifications for the authenticated user.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return ApiResponse::ok(['count' => $count]);
    }
}
