<?php

namespace Modules\Settings\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Modules\Settings\Models\Setting;
use Modules\Settings\Services\SettingsStore;

/**
 * Accepts a flat key=>value map and persists each entry.
 * Emits settings.updated only for keys whose stored value actually changed (dirty-aware).
 * When a key does not yet exist, its type defaults to 'string'.
 * When a key already exists, its existing type is preserved unless a type hint is provided.
 */
class BulkUpsertSettings
{
    public function __construct(private readonly SettingsStore $store) {}

    /**
     * @param  array<string, mixed>  $data   key => new PHP-typed value
     * @return array<string, mixed>          key => castedValue after save
     */
    public function handle(array $data): array
    {
        $changedKeys = [];

        // Load existing rows in one query for efficiency.
        $existing = Setting::whereIn('key', array_keys($data))
            ->get()
            ->keyBy('key');

        foreach ($data as $key => $newValue) {
            /** @var Setting|null $row */
            $row  = $existing->get($key);
            $type = $row?->type ?? 'string';

            // Reverse-cast through the SettingsStore so strict bool/json
            // semantics apply uniformly, surfacing failures as 422.
            try {
                $newStored = $this->store->reversecast($newValue, $type);
            } catch (\InvalidArgumentException $e) {
                throw new DomainException(
                    ErrorCodes::VALIDATION_FAILED,
                    "Setting '{$key}': ".$e->getMessage(),
                    422
                );
            }
            $oldStored = $row?->value;

            if ($newStored === $oldStored && $row !== null) {
                // Nothing changed — skip to avoid unnecessary events.
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value'     => $newStored,
                    'type'      => $type,
                    'group'     => $row?->group,
                    'is_public' => $row?->is_public ?? false,
                ]
            );

            $changedKeys[] = $key;
        }

        if (! empty($changedKeys)) {
            EventBus::emit('settings.updated', ['changed_keys' => $changedKeys]);
        }

        // Return the current stored map for all submitted keys.
        return $this->store->getMany(array_keys($data));
    }

}
