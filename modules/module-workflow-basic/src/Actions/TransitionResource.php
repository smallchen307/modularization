<?php

namespace Modules\Workflow\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Workflow\Models\WorkflowTransitionHistory;
use Modules\Workflow\WorkflowRegistry;

/**
 * Performs a workflow transition with the contract guarantees in Ch.7.9:
 * 1. Permission check (FORBIDDEN 403)
 * 2. Legal-transition check (CONFLICT 409 invalid_transition)
 * 3. Required-comment check (VALIDATION_FAILED 422)
 * 4. Persist history -> update resource state -> emit events
 */
class TransitionResource
{
    /** Reentrancy guard: forbids a listener-triggered transition from
     *  recursing into the same (model class, id, state_field) within one
     *  request, even before EventBus's MAX_DEPTH safeguard would fire. */
    private static array $inFlight = [];

    /**
     * @return array{model: Model, history: WorkflowTransitionHistory}
     */
    public function execute(
        string $resourceKey,
        Model $model,
        string $toStatus,
        ?string $comment,
        ?array $meta,
        ?User $actor,
    ): array {
        $config = WorkflowRegistry::get($resourceKey);
        if (! $config) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, "No workflow defined for {$resourceKey}", 404);
        }

        $stateField = $config['state_field'];
        $currentStatus = (string) $model->{$stateField};

        $transition = $this->findTransition($config, $currentStatus, $toStatus);
        if (! $transition) {
            throw new DomainException(
                'invalid_transition',
                "Cannot transition {$resourceKey} from '{$currentStatus}' to '{$toStatus}'",
                409,
            );
        }

        if (! empty($transition['permission'])) {
            if (! $actor || ! $actor->can($transition['permission'])) {
                throw new DomainException(ErrorCodes::FORBIDDEN, '無 '.$transition['permission'].' 權限', 403);
            }
        }

        if (($transition['requires_comment'] ?? false) && empty($comment)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'comment is required for this transition', 422);
        }

        $key = $model::class.':'.$model->getKey().':'.$stateField;
        if (isset(self::$inFlight[$key])) {
            throw new DomainException(
                'TRANSITION_REENTRANT',
                "Recursive transition on {$key} blocked.",
                409,
            );
        }
        self::$inFlight[$key] = true;

        try {
        return DB::transaction(function () use (
            $model, $stateField, $currentStatus, $toStatus, $transition, $comment, $meta, $actor, $resourceKey
        ) {
            $history = WorkflowTransitionHistory::create([
                'resource_type' => $model::class,
                'resource_id' => $model->getKey(),
                'state_field' => $stateField,
                'from_status' => $currentStatus,
                'to_status' => $toStatus,
                'transition_label' => $transition['label'] ?? null,
                'comment' => $comment,
                'meta' => $meta,
                'transitioned_by' => $actor?->id,
                'transition_at' => now(),
            ]);

            $model->{$stateField} = $toStatus;
            $model->save();

            EventBus::emit('workflow.transitioned', [
                'resource_type' => $model::class,
                'resource_key' => $resourceKey,
                'resource_id' => $model->getKey(),
                'state_field' => $stateField,
                'from' => $currentStatus,
                'to' => $toStatus,
                'transition_label' => $transition['label'] ?? null,
                'comment' => $comment,
                'meta' => $meta,
                'by_user_id' => $actor?->id,
                'history_id' => $history->id,
                'transition_at' => $history->transition_at?->toIso8601String(),
            ]);

            EventBus::emit('resource.status_changed', [
                'resource_type' => $model::class,
                'resource_key' => $resourceKey,
                'resource_id' => $model->getKey(),
                'state_field' => $stateField,
                'from' => $currentStatus,
                'to' => $toStatus,
                'by_user_id' => $actor?->id,
                'history_id' => $history->id,
            ]);

            return ['model' => $model, 'history' => $history];
        });
        } finally {
            unset(self::$inFlight[$key]);
        }
    }

    private function findTransition(array $config, string $from, string $to): ?array
    {
        foreach ($config['transitions'] as $t) {
            $froms = is_array($t['from']) ? $t['from'] : [$t['from']];
            if (in_array($from, $froms, true) && $t['to'] === $to) {
                return $t;
            }
        }

        return null;
    }
}
