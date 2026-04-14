<?php

namespace Modules\Commerce\Services;

/**
 * Server-authoritative shipping fee. Ch.7.16 says v0 supports fixed fee +
 * free-shipping-over-threshold; actual values come from module-settings if
 * available, otherwise a conservative default so a fresh install stays
 * deterministic without client input.
 */
class ShippingCalculator
{
    public const DEFAULT_FEE = 60;

    public const DEFAULT_FREE_THRESHOLD = 1000;

    public function calculate(int $subtotal): int
    {
        $fee = self::DEFAULT_FEE;
        $threshold = self::DEFAULT_FREE_THRESHOLD;

        if (class_exists(\Modules\Settings\Services\SettingsStore::class)) {
            $store = app(\Modules\Settings\Services\SettingsStore::class);
            $fee = (int) ($store->get('shipping_fee', self::DEFAULT_FEE) ?? self::DEFAULT_FEE);
            $threshold = (int) ($store->get('shipping_free_threshold', self::DEFAULT_FREE_THRESHOLD) ?? self::DEFAULT_FREE_THRESHOLD);
        }

        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0;
        }

        return max(0, $fee);
    }
}
