<?php

namespace App\Support;

/**
 * Counts SMS characters and credits the way the networks do.
 *
 * Plain text uses the GSM-7 alphabet: 160 characters in one SMS, 153 per part
 * when split. A single character outside it (an emoji, a curly quote pasted
 * from Word, Ghanaian letters like ɛ/ɔ) switches the whole message to Unicode:
 * 70 characters, 67 per part. A few GSM symbols (^ { } [ ] ~ | € \) count as two.
 *
 * resources/views/admin/communication/_bulk-sms.blade.php mirrors this in JS.
 */
final class SmsText
{
    public const GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    public const GSM_EXTENDED = "^{}\\[~]|€\f";

    /** Look-alike characters that can be swapped for plain ones to stay on the cheaper GSM rate. */
    public const REPLACEMENTS = [
        '‘' => "'", '’' => "'", '‚' => "'", '‛' => "'", '′' => "'",
        '“' => '"', '”' => '"', '„' => '"', '″' => '"',
        '–' => '-', '—' => '-', '−' => '-',
        '…' => '...', "\u{00A0}" => ' ', "\u{2009}" => ' ', "\u{200B}" => '',
        '•' => '-', '·' => '-', '×' => 'x', '¢' => 'c',
    ];

    public const MAX_SEGMENTS = 5;

    /**
     * @return array{encoding: string, length: int, segments: int, per_segment: int, unicode_chars: list<string>}
     */
    public static function analyse(string $text): array
    {
        $chars = mb_str_split($text);
        $units = 0;
        $unicode = [];
        foreach ($chars as $c) {
            if (str_contains(self::GSM_BASIC, $c)) {
                $units++;
            } elseif (str_contains(self::GSM_EXTENDED, $c)) {
                $units += 2;
            } else {
                $unicode[$c] = true;
            }
        }

        if ($unicode) {
            // UCS-2: characters outside the basic plane (most emoji) take two units.
            $length = array_sum(array_map(fn ($c) => mb_ord($c) > 0xFFFF ? 2 : 1, $chars));
            [$single, $multi] = [70, 67];
        } else {
            $length = $units;
            [$single, $multi] = [160, 153];
        }

        $segments = $length === 0 ? 0 : ($length <= $single ? 1 : (int) ceil($length / $multi));

        return [
            'encoding'      => $unicode ? 'unicode' : 'gsm',
            'length'        => $length,
            'segments'      => $segments,
            'per_segment'   => $segments > 1 ? $multi : $single,
            'unicode_chars' => array_keys($unicode),
        ];
    }

    /** Swap look-alike characters (curly quotes, dashes…) for their plain GSM forms. */
    public static function toGsm(string $text): string
    {
        return strtr($text, self::REPLACEMENTS);
    }
}
