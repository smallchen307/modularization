<?php

namespace Modules\Workflow\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Crud\ResourceRegistry;
use Modules\Workflow\Actions\TransitionResource;
use Modules\Workflow\Models\WorkflowTransitionHistory;
use Modules\Workflow\WorkflowRegistry;

class WorkflowController extends Controller
{
    public function transition(Request $request, string $resourceKey, int $id): JsonResponse
    {
        $manifest = ResourceRegistry::get($resourceKey);
        if (! $manifest) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Resource {$resourceKey} not found", 404);
        }

        $model = $manifest->model()->newQuery()->findOrFail($id);

        $toStatus = (string) $request->input('to_status', '');
        if ($toStatus === '') {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'to_status is required', 422);
        }

        $result = (new TransitionResource)->execute(
            resourceKey: $resourceKey,
            model: $model,
            toStatus: $toStatus,
            comment: $request->input('comment'),
            meta: $request->input('meta'),
            actor: $request->user(),
        );

        return ApiResponse::ok([
            'item' => $result['model']->toArray(),
            'transition' => $result['history']->toArray(),
        ]);
    }

    public function availableTransitions(Request $request, string $resourceKey, int $id): JsonResponse
    {
        $manifest = ResourceRegistry::get($resourceKey);
        if (! $manifest) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Resource {$resourceKey} not found", 404);
        }

        $model = $manifest->model()->newQuery()->findOrFail($id);
        $config = WorkflowRegistry::get($resourceKey);
        if (! $config) {
            return ApiResponse::ok(['available_transitions' => []]);
        }

        $stateField = $config['state_field'];
        $currentStatus = (string) $model->{$stateField};

        $available = [];
        foreach (WorkflowRegistry::transitionsFrom($resourceKey, $currentStatus) as $t) {
            $available[] = [
                'to_status' => $t['to'],
                'label' => $t['label'] ?? null,
                'requires_confirm' => (bool) ($t['requires_confirm'] ?? false),
                'requires_comment' => (bool) ($t['requires_comment'] ?? false),
                'permission' => $t['permission'] ?? null,
            ];
        }

        return ApiResponse::ok(['available_transitions' => $available]);
    }

    public function history(string $resourceKey, int $id): JsonResponse
    {
        $manifest = ResourceRegistry::get($resourceKey);
        if (! $manifest) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "Resource {$resourceKey} not found", 404);
        }

        $model = $manifest->model();
        $rows = WorkflowTransitionHistory::query()
            ->where('resource_type', $model::class)
            ->where('resource_id', $id)
            ->orderByDesc('transition_at')
            ->get();

        return ApiResponse::list($rows->toArray());
    }
}
