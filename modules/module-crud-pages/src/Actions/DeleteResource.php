<?php

namespace Modules\Crud\Actions;

use App\Core\EventBus;
use Illuminate\Database\Eloquent\Model;
use Modules\Crud\ResourceManifest;

class DeleteResource
{
    public function handle(ResourceManifest $manifest, Model $model): bool
    {
        $id = $model->getKey();
        $deleted = (bool) $model->delete();

        if ($deleted) {
            EventBus::emit('resource.deleted', [
                'resource_type' => $manifest->resourceKey,
                'resource_id' => $id,
            ]);
        }

        return $deleted;
    }
}
