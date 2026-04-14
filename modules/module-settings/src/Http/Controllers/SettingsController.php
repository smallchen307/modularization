<?php

namespace Modules\Settings\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Settings\Actions\BulkUpsertSettings;
use Modules\Settings\Http\Requests\BulkUpsertSettingsRequest;
use Modules\Settings\Models\Setting;
use Modules\Settings\Services\SettingsStore;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsStore $store,
        private readonly BulkUpsertSettings $bulkUpsert,
    ) {}

    // ------------------------------------------------------------------
    // GET /api/settings — public, only is_public keys
    // ------------------------------------------------------------------

    public function publicIndex(): JsonResponse
    {
        $rows = Setting::where('is_public', true)->get();

        return response()->json($this->store->toKeyValueMap($rows));
    }

    // ------------------------------------------------------------------
    // GET /admin/settings — auth:sanctum + can:settings:view
    // ------------------------------------------------------------------

    public function adminIndex(): JsonResponse
    {
        $rows = Setting::orderBy('group')->orderBy('key')->get();

        $items = $rows->map(fn (Setting $s) => [
            'key'       => $s->key,
            'value'     => $this->store->castValue($s->value, $s->type),
            'type'      => $s->type,
            'group'     => $s->group,
            'is_public' => $s->is_public,
        ])->values()->all();

        return ApiResponse::list($items, count($items));
    }

    // ------------------------------------------------------------------
    // PUT /admin/settings — auth:sanctum + can:settings:update
    // Accepts { key: value, key2: value2, ... }
    // ------------------------------------------------------------------

    public function bulkUpdate(BulkUpsertSettingsRequest $request): JsonResponse
    {
        $map = $this->bulkUpsert->handle($request->validated());

        return ApiResponse::ok($map);
    }

    // ------------------------------------------------------------------
    // DELETE /admin/settings/{key} — auth:sanctum + can:settings:update
    // ------------------------------------------------------------------

    public function destroy(string $key): JsonResponse
    {
        $setting = Setting::where('key', $key)->first();

        if ($setting === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Setting key [{$key}] not found.",
                404,
            );
        }

        $setting->delete();

        EventBus::emit('settings.updated', ['changed_keys' => [$key]]);

        return ApiResponse::ok(['deleted' => true]);
    }
}
