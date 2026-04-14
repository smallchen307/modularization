<?php

namespace Modules\I18n\Services;

use Modules\I18n\Models\Translation;

/**
 * Computes the fallback chain for a requested locale per spec Ch.33.5.
 *
 * Rules:
 *   - zh-TW → ['zh-TW', 'zh-CN', 'en']
 *   - zh-CN → ['zh-CN', 'en']
 *   - en     → ['en']
 *   - any unsupported locale → default chain ['zh-TW', 'zh-CN', 'en']
 */
class LocaleResolver
{
    /**
     * Return the ordered fallback chain starting from $requested.
     *
     * @return string[]
     */
    public function resolve(string $requested): array
    {
        $supported = Translation::SUPPORTED_LOCALES; // ['zh-TW', 'zh-CN', 'en']

        $index = array_search($requested, $supported, true);

        if ($index === false) {
            // Unsupported locale → full default chain
            return $supported;
        }

        // Slice from the found position to the end of the supported list
        return array_values(array_slice($supported, $index));
    }
}
