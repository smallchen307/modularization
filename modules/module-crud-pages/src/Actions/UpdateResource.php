<?php

namespace Modules\Crud\Actions;

use App\Core\EventBus;
use Illuminate\Database\Eloquent\Model;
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
        $model->save();

        EventBus::emit('resource.updated', [
            'resource_type' => $manifest->resourceKey,
            'resource_id' => $model->getKey(),
            'changes' => $changes,
        ]);

        return $model;
    }
}
