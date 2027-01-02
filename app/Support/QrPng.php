<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * QR code as a PNG data URI, painted straight from the QR module grid with GD.
 * DomPDF shows PNGs reliably; it does not draw SVG QR codes.
 */
class QrPng
{
    /** @return string|null data:image/png;base64,… or null if GD is missing */
    public static function dataUri(string $data, int $px = 200, int $quiet = 2): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;

        $matrix = Encoder::encode($data, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $n      = $matrix->getWidth();
        $cells  = $n + 2 * $quiet;
        $scale  = max(1, intdiv($px, $cells));
        $size   = $cells * $scale;

        $im    = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefill($im, 0, 0, $white);

        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $x1 = ($x + $quiet) * $scale;
                    $y1 = ($y + $quiet) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($im, null, 6);
        $png = ob_get_clean();
        imagedestroy($im);

        return $png ? 'data:image/png;base64,' . base64_encode($png) : null;
    }
}
