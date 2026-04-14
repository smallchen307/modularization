<?php

namespace Modules\Invoice\Services;

/**
 * FR-INVOICE-011: 台灣統一編號 (VAT ID) 檢核 — 財政部公告演算法。
 * 8 位數字，每一位乘上對應的權重 (1,2,1,2,1,2,4,1)，
 * 每位乘積如 >= 10 則拆十位+個位相加；
 * 總和 mod 10 == 0 為有效。
 * 第 7 位若為 7 時，最後兩位加起來 mod 10 == 0 亦視為有效 (舊規則)。
 */
class UniformNumberValidator
{
    private const WEIGHTS = [1, 2, 1, 2, 1, 2, 4, 1];

    public static function isValid(string $id): bool
    {
        if (! preg_match('/^\d{8}$/', $id)) {
            return false;
        }

        $digits = array_map('intval', str_split($id));
        $sum = 0;
        foreach ($digits as $i => $d) {
            $prod = $d * self::WEIGHTS[$i];
            $sum += intdiv($prod, 10) + ($prod % 10);
        }

        // MOF revised rule (post 2023): divisible by 5 (was 10).
        if ($sum % 5 === 0) {
            return true;
        }

        // Legacy digit[6]==7 fallback preserved for historical ids.
        if ($digits[6] === 7 && (($sum - 1) % 5 === 0)) {
            return true;
        }

        return false;
    }
}
