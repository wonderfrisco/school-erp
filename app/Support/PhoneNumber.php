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

    /**
     * Every Ghana number in a field as people actually type it into records:
     * several numbers ("0208124934/0244138342", "0555688786 OR 0265112171",
     * "0242019633 0246146877"), a letter O for a zero ("O277194696"), or a
     * mobile number without its leading 0 ("553616453"). Strict input such as
     * a login form should use normalizeGhana() instead.
     *
     * @return list<string>  +233… numbers, first one first, no repeats
     */
    public static function ghanaAll(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        if ($one = self::normalizeGhana($raw)) {
            return [$one];
        }

        // A letter O typed for a zero, next to a digit.
        $raw = preg_replace('/(?<=\d)[oO]|[oO](?=\d)/', '0', $raw);
        if ($one = self::normalizeGhana($raw)) {
            return [$one];
        }

        // One mobile number missing its leading 0 (and nothing else in the field).
        $digits = preg_replace('/\D/', '', $raw);
        if (strlen($digits) === 9 && in_array($digits[0], ['2', '5'], true) && preg_match('/^[\d\s.\-()]+$/', $raw)) {
            return [self::ghana('0'.$digits)];
        }

        // Several numbers: join digit groups until they make a number
        // ("0244 123 456 / 020 111 2222"), then start again.
        $found = [];
        $buffer = '';
        foreach (preg_split('/[^\d+]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $token) {
            if (preg_match('/^0\d{19}$/', $token) && ($a = self::ghana(substr($token, 0, 10))) && ($b = self::ghana(substr($token, 10)))) {
                array_push($found, $a, $b); // two numbers typed with no gap
                $buffer = '';
                continue;
            }
            $buffer .= $token;
            if ($n = self::ghana($buffer)) {
                $found[] = $n;
                $buffer = '';
            } elseif (strlen(ltrim($buffer, '+')) >= 12) {
                $buffer = ($n = self::ghana($token)) ? '' : $token;
                if ($n) {
                    $found[] = $n;
                }
            }
        }

        return array_values(array_unique($found));
    }

    /** The first Ghana number in a record's phone field, read leniently (see ghanaAll). */
    public static function firstGhana(?string $raw): ?string
    {
        return self::ghanaAll($raw)[0] ?? null;
    }

    /**
     * Why no Ghana number can be read from this field, in words for the
     * person fixing it; null when one can.
     */
    public static function problem(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return 'No phone number';
        }
        if (self::ghanaAll($raw)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', preg_replace('/(?<=\d)[oO]|[oO](?=\d)/', '0', $raw));
        $compact = preg_replace('/[^\d+]/', '', $raw);

        return match (true) {
            strlen($digits) < 5 => 'A name or other text, not a phone number',
            str_starts_with($compact, '00') || (str_starts_with($compact, '+') && ! str_starts_with($compact, '+233'))
                || (strlen($digits) >= 11 && ! str_starts_with($digits, '0') && ! str_starts_with($digits, '233'))
                => 'Foreign number (SMS only reaches Ghana numbers)',
            strlen($digits) === 9 && $digits[0] === '0' => 'A digit is missing',
            strlen($digits) < 9 => 'Too short to be a phone number',
            strlen($digits) === 11 && $digits[0] === '0' => 'One digit too many',
            strlen($digits) === 10 && $digits[0] !== '0' => 'Not a Ghana number (10 digits without a leading 0)',
            default => 'Not a valid Ghana mobile number',
        };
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
