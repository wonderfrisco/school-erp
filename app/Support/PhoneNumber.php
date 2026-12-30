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
        if (self::isBlank($raw)) {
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
                => self::ABROAD,
            strlen($digits) === 9 && $digits[0] === '0' => 'A digit is missing',
            strlen($digits) < 9 => 'Too short to be a phone number',
            strlen($digits) === 11 && $digits[0] === '0' => 'One digit too many',
            strlen($digits) === 10 && $digits[0] !== '0' => 'Not a Ghana number (10 digits without a leading 0)',
            default => 'Not a valid Ghana mobile number',
        };
    }

    public const ABROAD = 'Number abroad (SMS only reaches Ghana numbers)';

    /** "N/A", "none", "-" and the like: a phone field that means "no number". */
    public static function isBlank(?string $raw): bool
    {
        $raw = strtolower(trim((string) $raw, " \t\n\r\0\x0B."));

        return in_array($raw, ['', 'n/a', 'na', 'nil', 'none', 'null', '-', '--', '0', 'no', 'nill', 'not available'], true);
    }

    /** One international number outside Ghana (+44…, 0044…) as +…, or null. */
    public static function abroad(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if (! preg_match('/^(\+|00)[\d\s().\-]+$/', $raw)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $raw);
        if (str_starts_with($raw, '00')) {
            $digits = substr($digits, 2);
        }

        return ! str_starts_with($digits, '233') && strlen($digits) >= 8 && strlen($digits) <= 15 ? '+'.$digits : null;
    }

    /** +233244123456 → 0244123456 (how numbers are kept on record). */
    public static function local(string $e164): string
    {
        return str_starts_with($e164, '+233') ? '0'.substr($e164, 4) : $e164;
    }

    /**
     * A single number typed into a form, in the form we keep on record:
     * 0244123456 for Ghana, +447911123456 for abroad; null when it isn't one
     * usable number (see entryError for why).
     */
    public static function forStorage(?string $raw): ?string
    {
        $found = self::ghanaAll($raw);
        if (count($found) === 1) {
            return self::local($found[0]);
        }

        return $found ? null : self::abroad($raw);
    }

    /** Why a form's phone field can't be saved, or null when it can. */
    public static function entryError(?string $raw, string $other = 'Put any other number in its own field.'): ?string
    {
        if (count(self::ghanaAll($raw)) > 1) {
            return 'Enter one phone number only. '.$other;
        }
        if (self::forStorage($raw)) {
            return null;
        }
        $problem = self::problem($raw);

        return $problem === 'No phone number' ? 'Enter a phone number.' : $problem.'.';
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
