<?php

namespace App\Services;

use App\Jobs\NotifyHostVisitorArrivedJob;
use App\Models\Staff;
use App\Models\Visitor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VisitorService
{
    public function checkIn(array $data, int $schoolId, ?int $checkedInBy = null): Visitor
    {
        $visitor = Visitor::create([
            'school_id' => $schoolId,
            'visitor_name' => $data['visitor_name'],
            'phone' => $data['phone'],
            'id_number' => $data['id_number'] ?? null,
            'purpose' => $data['purpose'],
            'host_staff_id' => $data['host_staff_id'] ?? null,
            'badge_code' => $this->generateBadgeCode(),
            'status' => 'checked_in',
            'checked_in_at' => now(),
            'checked_in_by' => $checkedInBy,
        ]);

        if ($visitor->host_staff_id) {
            NotifyHostVisitorArrivedJob::dispatch($visitor);
        }

        return $visitor;
    }

    public function checkOut(Visitor $visitor, ?int $checkedOutBy = null): void
    {
        if (!$visitor->isOnSite()) {
            throw new \RuntimeException('Visitor is already checked out.');
        }

        $visitor->update([
            'status' => 'checked_out',
            'checked_out_at' => now(),
            'checked_out_by' => $checkedOutBy,
        ]);
    }

    public function findByBadgeOrPhone(string $value): ?Visitor
    {
        return Visitor::where('status', 'checked_in')
            ->where(fn ($q) => $q->where('badge_code', $value)->orWhere('phone', $value))
            ->latest('checked_in_at')
            ->first();
    }

    /**
     * Host lookup for visitor check-in. The public kiosk uses this too, so
     * staff IDs (a sign-in identifier) are only searchable and returned
     * when $internal is true, i.e. for signed-in staff.
     */
    public function searchHostStaff(?string $query, bool $internal = false): \Illuminate\Support\Collection
    {
        return Staff::where('status', 'active')
            ->when($query, fn ($q) => $q->where(function ($s) use ($query, $internal) {
                $s->where('full_name', 'like', "%{$query}%");
                if ($internal) {
                    $s->orWhere('staff_number', 'like', "%{$query}%");
                }
            }))
            ->limit(15)
            ->get(['id', 'full_name', 'staff_number', 'department_id'])
            ->map(fn ($s) => array_filter([
                'id' => $s->id,
                'name' => $s->full_name,
                'staff_number' => $internal ? $s->staff_number : null,
                'department' => $s->department_name,
            ], fn ($v) => $v !== null));
    }

    public function autoCheckoutStale(): int
    {
        $stale = Visitor::withoutSchoolScope()
            ->where('status', 'checked_in')
            ->where('checked_in_at', '<', now()->startOfDay())
            ->get();

        foreach ($stale as $visitor) {
            $visitor->update(['status' => 'checked_out', 'checked_out_at' => now()]);
        }

        return $stale->count();
    }

    /**
     * Generate the printable visitor pass PDF and return the storage path.
     */
    public function generatePass(Visitor $visitor): string
    {
        $visitor->loadMissing(['school', 'host']);

        $qrCode = $this->makeQr("VISITOR:{$visitor->badge_code}");

        $pdf = Pdf::loadView('admin.visitors.pass-pdf', [
            'visitor' => $visitor,
            'school' => $visitor->school,
            'qrCode' => $qrCode,
        ])->setPaper([0, 0, 242.65, 153.07], 'portrait');

        $path = "visitor-passes/{$visitor->school_id}/{$visitor->badge_code}.pdf";
        Storage::put($path, $pdf->output());

        return storage_path("app/{$path}");
    }

    private function makeQr(string $data): string
    {
        // Paint the PNG from the QR grid (the SVG route below draws blank
        // since the QR library switched from <rect> cells to one <path>).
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

        $svg = (string) QrCode::format('svg')->size(100)->margin(1)->generate($data);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Rasterise a simple black-and-white SVG QR code to PNG via GD — DomPDF
     * can't size viewBox-only SVGs (see IdCardService::svgQrToPng for the same fix).
     */
    private function svgQrToPng(string $svg, int $size): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;

        $im = imagecreatetruecolor($size, $size);
        if (!$im) return null;

        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefill($im, 0, 0, $white);

        preg_match('/viewBox=["\']0 0 (\d+(?:\.\d+)?) (\d+(?:\.\d+)?)["\']/', $svg, $vb);
        $vbSize = isset($vb[1]) ? (float) $vb[1] : 100.0;
        if ($vbSize <= 0) $vbSize = 100.0;
        $scale = $size / $vbSize;

        preg_match_all('/<rect[^>]*>/i', $svg, $rects);
        foreach ($rects[0] as $rect) {
            if (preg_match('/fill\s*[:=]["\']?\s*(#(?:fff|ffffff)|white|rgb\(255,255,255\))/i', $rect)) continue;

            preg_match('/\bx\s*=\s*["\']([0-9.]+)["\']/', $rect, $mx);
            preg_match('/\by\s*=\s*["\']([0-9.]+)["\']/', $rect, $my);
            preg_match('/\bwidth\s*=\s*["\']([0-9.]+)["\']/', $rect, $mw);
            preg_match('/\bheight\s*=\s*["\']([0-9.]+)["\']/', $rect, $mh);

            if (!isset($mx[1], $my[1], $mw[1], $mh[1])) continue;

            $x1 = (int) round((float) $mx[1] * $scale);
            $y1 = (int) round((float) $my[1] * $scale);
            $x2 = (int) round(($mx[1] + $mw[1]) * $scale) - 1;
            $y2 = (int) round(($my[1] + $mh[1]) * $scale) - 1;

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

    private function generateBadgeCode(): string
    {
        do {
            $code = 'VIS-' . strtoupper(Str::random(6));
        } while (Visitor::withoutSchoolScope()->where('badge_code', $code)->exists());

        return $code;
    }
}
