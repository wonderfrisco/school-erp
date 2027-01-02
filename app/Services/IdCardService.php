<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Staff;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class IdCardService
{
    // Programme colour palette (cycles through if >16 programmes)
    private array $programmeColors = [
        ['bg' => '#1e3a8a', 'accent' => '#f59e0b', 'label' => '#ffffff'],  // navy + gold
        ['bg' => '#065f46', 'accent' => '#34d399', 'label' => '#ffffff'],  // forest + mint
        ['bg' => '#7c1d6f', 'accent' => '#f0abfc', 'label' => '#ffffff'],  // plum + pink
        ['bg' => '#92400e', 'accent' => '#fcd34d', 'label' => '#ffffff'],  // amber + sun
        ['bg' => '#1e40af', 'accent' => '#60a5fa', 'label' => '#ffffff'],  // blue + sky
        ['bg' => '#991b1b', 'accent' => '#fca5a5', 'label' => '#ffffff'],  // red + rose
        ['bg' => '#0f766e', 'accent' => '#2dd4bf', 'label' => '#ffffff'],  // teal + cyan
        ['bg' => '#374151', 'accent' => '#d1d5db', 'label' => '#ffffff'],  // slate + silver
        ['bg' => '#312e81', 'accent' => '#a5f3fc', 'label' => '#ffffff'],  // indigo + aqua
        ['bg' => '#14532d', 'accent' => '#86efac', 'label' => '#ffffff'],  // emerald + mint
        ['bg' => '#4a1942', 'accent' => '#f9a8d4', 'label' => '#ffffff'],  // maroon + blush
        ['bg' => '#1c1917', 'accent' => '#fb923c', 'label' => '#ffffff'],  // charcoal + flame
        ['bg' => '#0c4a6e', 'accent' => '#fde68a', 'label' => '#ffffff'],  // ocean + gold
        ['bg' => '#701a75', 'accent' => '#86efac', 'label' => '#ffffff'],  // purple + mint
        ['bg' => '#7f1d1d', 'accent' => '#fcd34d', 'label' => '#ffffff'],  // crimson + gold
        ['bg' => '#134e4a', 'accent' => '#fda4af', 'label' => '#ffffff'],  // jade + rose
    ];

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Generate a single ID card PDF (front + back pages) and return the storage path.
     */
    public function generate(Student|Staff $model, string $type, ?int $themeIndex = null): string
    {
        $school = $model->school ?? $model->school()->withoutGlobalScopes()->first();

        if (!$school) {
            throw new \RuntimeException("School not found for {$type} ID {$model->id}");
        }

        $qrData = $type === 'student'
            ? 'STUDENT:' . ($model->index_number ?? $model->id) . ':' . ($school->emis_code ?? $school->id)
            : 'STAFF:' . ($model->staff_number ?? $model->id) . ':' . ($school->emis_code ?? $school->id);

        $qrCode = $this->makeQr($qrData);

        // Photo — try private disk first, then local/public as legacy fallback
        $photoB64  = null;
        $photoMime = 'image/jpeg';
        $photoField = $type === 'student' ? 'passport_photo' : 'photo';

        if ($model->$photoField) {
            $raw = null;
            foreach (['private', 'local', 'public'] as $diskName) {
                $d = Storage::disk($diskName);
                if ($d->exists($model->$photoField)) {
                    $raw = $d->get($model->$photoField);
                    break;
                }
            }
            if ($raw !== null) {
                $ext  = strtolower(pathinfo($model->$photoField, PATHINFO_EXTENSION));
                $photoMime = match($ext) { 'png' => 'image/png', 'gif' => 'image/gif', default => 'image/jpeg' };

                // Verify magic bytes
                $magic = substr($raw, 0, 4);
                $isReal = str_starts_with($magic, "\xFF\xD8")
                       || str_starts_with($magic, "\x89PNG")
                       || str_starts_with($magic, "GIF8");
                if ($isReal) {
                    // Crop to face-focused square so it sits correctly in the circular frame
                    $photoB64 = $this->cropPhotoSquare($raw, 200, $ext === 'png' ? 'png' : 'jpeg', 82)
                             ?? base64_encode($raw);
                }
            }
        }

        // Logo
        $logoB64  = null;
        $logoMime = 'image/png';
        if ($school->logo) {
            $disk = Storage::disk('public');
            if ($disk->exists($school->logo)) {
                $raw  = $disk->get($school->logo);
                $ext  = strtolower(pathinfo($school->logo, PATHINFO_EXTENSION));
                $logoMime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };
                $logoB64  = $this->compressImage($raw, 60, 60, $ext === 'png' ? 'png' : 'jpeg', 85)
                         ?? base64_encode($raw);
            }
        }

        // Head's signature
        $sigB64       = null;
        $sigMime      = 'image/png';
        $headName     = $school->headmaster_name ?? null;
        $sigPath      = $school->signaturePath;   // uses getSignaturePathAttribute()
        if ($sigPath && file_exists($sigPath)) {
            $raw     = file_get_contents($sigPath);
            $ext     = strtolower(pathinfo($sigPath, PATHINFO_EXTENSION));
            $sigMime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };
            // Keep aspect ratio, max 140×40pt at 96dpi
            $sigB64  = $this->compressImage($raw, 140, 40, $ext === 'png' ? 'png' : 'jpeg', 85)
                    ?? base64_encode($raw);
        }

        // Programme colour — user override takes precedence, then auto-detect from program_id
        $progColor = $this->programmeColors[0];
        if ($themeIndex !== null) {
            $progColor = $this->programmeColors[$themeIndex % count($this->programmeColors)];
        } elseif ($type === 'student' && $model->program_id) {
            $idx = ($model->program_id - 1) % count($this->programmeColors);
            $progColor = $this->programmeColors[$idx];
        } elseif ($type === 'staff') {
            $progColor = $this->programmeColors[1]; // Forest green default for staff
        }

        // Subject names (staff only — loaded via subjects.subject eager load)
        $subjectNames = null;
        if ($type === 'staff' && $model->relationLoaded('subjects')) {
            $names = $model->subjects->pluck('subject.name')->filter()->unique()->take(3)->implode(', ');
            $subjectNames = $names ?: null;
        }

        // Staff department — the Staff model has BOTH a 'department' string column (legacy)
        // and a department() BelongsTo relationship. When findOrFail() fetches all columns,
        // Eloquent's getAttribute() returns the string column, shadowing the relationship.
        // Use getRelation() to access the eager-loaded Department model directly,
        // and fall back to the legacy string column for un-linked staff.
        $staffDeptName = null;
        if ($type === 'staff') {
            if ($model->relationLoaded('department')) {
                $staffDeptName = $model->getRelation('department')?->name;
            }
            // Fallback: old string 'department' column (staff with no department_id set)
            if (!$staffDeptName) {
                $attrs = $model->getAttributes();
                $staffDeptName = !empty($attrs['department']) ? $attrs['department'] : null;
            }
        }

        // Expiry date + academic year name
        $expiryDate       = null;
        $academicYearName = null;
        if ($type === 'student') {
            // Academic year label (for "Academic Year" field on front)
            if ($model->academic_year_id) {
                $ay = AcademicYear::find($model->academic_year_id);
                $academicYearName = $ay?->name;
            }
            // Validity = 3 years from admission date; fall back to today so it always shows
            $baseDate   = $model->admission_date ?? now();
            $expiryDate = $baseDate->copy()->addYears(3)->format('d M Y');
        } elseif ($type === 'staff') {
            $ay = AcademicYear::current();
            $expiryDate       = $ay?->end_date?->format('M Y');
            $academicYearName = $ay?->name;
        }

        // Card serial number
        $identifier = $type === 'student' ? $model->index_number : $model->staff_number;
        $schoolCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr($school->name, 0, 3)));
        $serial = $schoolCode . '-' . strtoupper($type[0]) . '-' . strtoupper($identifier);

        $pdf = Pdf::loadView("admin.idcards.{$type}-pdf", compact(
            'model', 'school', 'qrCode', 'photoB64', 'photoMime',
            'logoB64', 'logoMime', 'progColor', 'expiryDate', 'serial', 'academicYearName',
            'sigB64', 'sigMime', 'headName', 'subjectNames', 'staffDeptName'
        ))
        // CR80 landscape: 85.6mm x 54mm = 242.65pt x 153.07pt
        // Two pages stacked portrait would be odd; use landscape with 2 pages
        ->setPaper([0, 0, 242.65, 153.07], 'portrait');

        $path = "idcards/{$school->id}/{$type}/{$identifier}.pdf";
        Storage::put($path, $pdf->output());

        return storage_path("app/{$path}");
    }

    /**
     * Generate bulk ID cards and return paths.
     */
    public function generateBulk(array $models, string $type): array
    {
        $paths = [];
        foreach ($models as $model) {
            try {
                $paths[] = $this->generate($model, $type);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("ID card failed for {$type} {$model->id}: {$e->getMessage()}");
            }
        }
        return $paths;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    public function makeQr(string $data): string
    {
        // Generate as SVG first (no extension needed), then render to PNG via GD
        // so DomPDF receives a format with real pixel dimensions (avoids the
        // SVG viewBox-only dimension = 0 → division-by-zero in Image.php).
        // Paint the PNG from the QR grid (the SVG route below left it blank
        // once the QR library switched from <rect> cells to one <path>).
        try {
            if ($png = \App\Support\QrPng::dataUri($data, 200)) {
                return $png;
            }
        } catch (\Throwable) {
            // fall through
        }

        if (function_exists('imagecreatetruecolor')) {
            try {
                $svg = (string) QrCode::format('svg')->size(200)->margin(2)->generate($data);
                $png = $this->svgQrToPng($svg, 200);
                if ($png !== null) {
                    return 'data:image/png;base64,' . $png;
                }
            } catch (\Throwable) {
                // fall through to inline SVG
            }
        }

        // Fallback: embed SVG inline as a data URI (may work on some DomPDF configs)
        $svg = (string) QrCode::format('svg')->size(100)->margin(1)->generate($data);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Rasterise a simple black-and-white SVG QR code to a PNG using GD.
     * Works by scanning the SVG rectangles and painting them onto a GD canvas.
     */
    private function svgQrToPng(string $svg, int $size): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;

        // Extract all <rect> or <path> fill colours and positions from the SVG.
        // simple-qrcode SVGs are composed entirely of filled black rectangles.
        $im = imagecreatetruecolor($size, $size);
        if (!$im) return null;

        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im,   0,   0,   0);
        imagefill($im, 0, 0, $white);

        // Parse viewBox to compute scale factor
        preg_match('/viewBox=["\']0 0 (\d+(?:\.\d+)?) (\d+(?:\.\d+)?)["\']/', $svg, $vb);
        $vbSize = isset($vb[1]) ? (float)$vb[1] : 100.0;
        if ($vbSize <= 0) $vbSize = 100.0;
        $scale = $size / $vbSize;

        // Find all rectangles (the QR modules are rects with fill "#000000" or no fill attr)
        preg_match_all('/<rect[^>]*>/i', $svg, $rects);
        foreach ($rects[0] as $rect) {
            // Skip white/background rectangles
            if (preg_match('/fill\s*[:=]["\']?\s*(#(?:fff|ffffff)|white|rgb\(255,255,255\))/i', $rect)) continue;

            preg_match('/\bx\s*=\s*["\']([0-9.]+)["\']/', $rect, $mx);
            preg_match('/\by\s*=\s*["\']([0-9.]+)["\']/', $rect, $my);
            preg_match('/\bwidth\s*=\s*["\']([0-9.]+)["\']/', $rect, $mw);
            preg_match('/\bheight\s*=\s*["\']([0-9.]+)["\']/', $rect, $mh);

            if (!isset($mx[1], $my[1], $mw[1], $mh[1])) continue;

            $x1 = (int)round((float)$mx[1] * $scale);
            $y1 = (int)round((float)$my[1] * $scale);
            $x2 = (int)round(($mx[1] + $mw[1]) * $scale) - 1;
            $y2 = (int)round(($my[1] + $mh[1]) * $scale) - 1;

            if ($x2 >= $x1 && $y2 >= $y1) {
                imagefilledrectangle($im, $x1, $y1, $x2, $y2, $black);
            }
        }

        ob_start();
        imagepng($im, null, 6);
        $png = ob_get_clean();
        imagedestroy($im);

        return $png ? base64_encode($png) : null;
    }

    /**
     * Crop a passport photo to a square centred horizontally and biased toward
     * the top (face area), then resize to $size × $size.
     * Used so the face fills the circular frame correctly in DomPDF.
     */
    private function cropPhotoSquare(string $raw, int $size, string $format, int $quality): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $src = @imagecreatefromstring($raw);
        if (!$src) return null;

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) return null;  // guard against corrupt/0-dimension images

        // Square side = shorter dimension
        $side  = min($origW, $origH);

        // Centre horizontally; for portrait photos bias toward the top (face area)
        $cropX = (int)(($origW - $side) / 2);
        $cropY = $origH > $origW
            ? (int)($origH * 0.03)          // portrait: start 3% from top
            : (int)(($origH - $side) / 2);  // square/landscape: true centre

        // Guard against running past the bottom
        if ($cropY + $side > $origH) $cropY = $origH - $side;

        $dst = imagecreatetruecolor($size, $size);
        if ($format === 'png') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefilledrectangle($dst, 0, 0, $size, $size,
                imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $size, $size, $side, $side);
        ob_start();
        match($format) {
            'png'   => imagepng($dst, null, min(9, (int) round((100 - $quality) / 11))),
            default => imagejpeg($dst, null, $quality),
        };
        return base64_encode(ob_get_clean());
    }

    private function compressImage(string $raw, int $maxW, int $maxH, string $format, int $quality): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $src = @imagecreatefromstring($raw);
        if (!$src) return null;

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) return null;  // guard: corrupt image or 0-dimension GD result
        if ($origW <= $maxW && $origH <= $maxH) return base64_encode($raw);

        $ratio = min($maxW / $origW, $maxH / $origH);
        $newW  = max(1, (int) round($origW * $ratio));
        $newH  = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($format === 'png') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        ob_start();
        match($format) {
            'png'   => imagepng($dst, null, min(9, (int) round((100 - $quality) / 11))),
            default => imagejpeg($dst, null, $quality),
        };
        return base64_encode(ob_get_clean());
    }
}
