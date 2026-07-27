<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * Normalize to a Ghana number in E.164 (+233XXXXXXXXX), or null.
     * Used by SMS — local providers only route Ghana numbers.
     */
    public static function normalizeGhana(string $phone): ?string
    {
        return self::ghana(self::clean($phone));
    }

    /**
     * Normalize to E.164 — Ghana rules first, then any international +XXXXXXXXX.
     * Used by WhatsApp, which routes globally.
     */
    public static function normalizeE164(string $phone): ?string
    {
        $cleaned = self::clean($phone);

        if ($ghana = self::ghana($cleaned)) {
            return $ghana;
        }
        if (str_starts_with($cleaned, '+') && strlen($cleaned) >= 10) {
            return $cleaned;
        }

        return null;
    }

    private static function clean(string $phone): string
    {
        return preg_replace('/[^\d+]/', '', $phone);
    }

    private static function ghana(string $cleaned): ?string
    {
        if (str_starts_with($cleaned, '0') && strlen($cleaned) === 10) {
            return '+233'.substr($cleaned, 1);
        }
        if (str_starts_with($cleaned, '233') && strlen($cleaned) === 12) {
            return '+'.$cleaned;
        }
        if (str_starts_with($cleaned, '+233') && strlen($cleaned) === 13) {
            return $cleaned;
        }

        return null;
    }
}
