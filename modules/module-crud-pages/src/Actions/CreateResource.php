<?php

namespace Modules\Crud\Actions;

use App\Core\EventBus;
use Illuminate\Database\Eloquent\Model;
use Modules\Crud\ResourceManifest;

class CreateResource
{
    public function handle(ResourceManifest $manifest, array $input): Model
    {
        $model = $manifest->model();
        $payload = array_intersect_key($input, array_flip($manifest->fillable()));
        $model->fill($payload);
        $model->save();

        EventBus::emit('resource.created', [
            'resource_type' => $manifest->resourceKey,
            'resource_id' => $model->getKey(),
        ]);

        return $model;
    }
}
