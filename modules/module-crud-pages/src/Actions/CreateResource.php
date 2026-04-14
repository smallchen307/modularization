<?php

namespace Modules\Crud\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Modules\Crud\ResourceManifest;

class CreateResource
{
    public function handle(ResourceManifest $manifest, array $input): Model
    {
        $model = $manifest->model();
        $payload = array_intersect_key($input, array_flip($manifest->fillable()));
        $model->fill($payload);

        try {
            $saved = $model->save();
        } catch (QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                throw new DomainException(ErrorCodes::CONFLICT, '資料重複或衝突', 409);
            }
            throw $e;
        }

        if (! $saved) {
            throw new DomainException(ErrorCodes::HTTP_ERROR, '儲存失敗', 500);
        }

        EventBus::emit('resource.created', [
            'resource_type' => $manifest->resourceKey,
            'resource_id' => $model->getKey(),
        ]);

        return $model;
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        // MySQL: SQLSTATE 23000 / code 1062; SQLite: 23000 / 'UNIQUE constraint failed'
        $sqlState = $e->getCode();

        return $sqlState === '23000' || str_contains($e->getMessage(), 'UNIQUE constraint');
    }
}
