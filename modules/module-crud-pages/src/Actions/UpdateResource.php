<?php

namespace Modules\Crud\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Modules\Crud\ResourceManifest;

class UpdateResource
{
    public function handle(ResourceManifest $manifest, Model $model, array $input): Model
    {
        $payload = array_intersect_key($input, array_flip($manifest->fillable()));
        $model->fill($payload);

        if (! $model->isDirty()) {
            return $model;
        }

        $changes = array_keys($model->getDirty());

        try {
            $saved = $model->save();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE constraint')) {
                throw new DomainException(ErrorCodes::CONFLICT, '資料重複或衝突', 409);
            }
            throw $e;
        }

        if (! $saved) {
            throw new DomainException(ErrorCodes::HTTP_ERROR, '儲存失敗', 500);
        }

        EventBus::emit('resource.updated', [
            'resource_type' => $manifest->resourceKey,
            'resource_id' => $model->getKey(),
            'changes' => $changes,
        ]);

        return $model;
    }
}
