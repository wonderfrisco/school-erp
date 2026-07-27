<?php

namespace App\Exports\Concerns;

trait UsesThemeColors
{
    /**
     * Resolve the school's theme primary color into the RGB hex strings
     * (no leading #) that PhpSpreadsheet's color arrays expect, plus a
     * light tint (for strips/alt rows) and a dark shade (for accents).
     */
    protected function themeColors(): array
    {
        $hex = ltrim(school_primary_color(), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        $blendToWhite = fn ($c, $pct) => (int) round($c + (255 - $c) * $pct);
        $shade = fn ($c, $pct) => (int) round($c * $pct);

        $light = sprintf('%02X%02X%02X', $blendToWhite($r, 0.92), $blendToWhite($g, 0.92), $blendToWhite($b, 0.92));
        $faint = sprintf('%02X%02X%02X', $blendToWhite($r, 0.96), $blendToWhite($g, 0.96), $blendToWhite($b, 0.96));
        $dark = sprintf('%02X%02X%02X', $shade($r, 0.7), $shade($g, 0.7), $shade($b, 0.7));

        return ['banner' => strtoupper($hex), 'light' => $light, 'faint' => $faint, 'dark' => $dark];
    }
}
