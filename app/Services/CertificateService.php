<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Transcript;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CertificateService
{
    private array $pdfOptions = [
        'compress'             => true,
        'dpi'                  => 96,
        'isRemoteEnabled'      => false,
        'isHtml5ParserEnabled' => true,
    ];

    // ─────────────────────────────────────────────────────────────────────────

    public function generateCertificate(Certificate $certificate): Certificate
    {
        $student = $certificate->student->load(['class', 'academicYear', 'school', 'program']);
        $school  = $student->school;

        $this->deleteFile($certificate->file_path);

        // Load grades for this academic year to drive the achievement tier + stats
        $grades      = \App\Models\Grade::where('student_id', $student->id)
            ->where('academic_year_id', $certificate->academic_year_id)
            ->get();
        $passMark    = $school->passMark();
        $totalScore  = $grades->sum(fn($g) => $g->total_score ?? 0);
        $totalCount  = $grades->count();
        $avgScore    = $totalCount > 0 ? round($totalScore / $totalCount, 1) : null;
        $totalPassed = $grades->filter(fn($g) => ($g->total_score ?? 0) >= $passMark)->count();
        $tier        = $school->performanceTier($avgScore ?? 0);
        $tierLabel   = $totalCount > 0 ? $tier['label'] : null;
        $tierBg      = $tier['bg']    ?? '#6b7280';
        $tierColor   = $tier['color'] ?? '#ffffff';
        $pdfSystemName = $school->pdfSystemName();

        // Formatted serial number baked into the certificate
        $schoolCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr($school->name, 0, 4)));
        $yearCode   = preg_replace('/[^0-9\/\-]/', '', $certificate->academicYear?->name ?? '');
        $tokenCode  = strtoupper(substr($certificate->unique_token, 0, 8));
        $serialNo   = "{$schoolCode}-{$yearCode}-{$tokenCode}";

        $verifyUrl = route('public.certificate', ['token' => $certificate->unique_token]);
        $qrCode    = $this->makeQr($verifyUrl);

        $logoData  = $this->getLogoData($school);
        $logoMime  = $this->logoMime ?? 'image/png';
        $photoData = $this->getPhotoData($student);

        $pdf = Pdf::loadView('admin.certificates.certificate-pdf',
                    compact('certificate', 'student', 'school', 'qrCode', 'verifyUrl',
                            'logoData', 'logoMime', 'photoData', 'passMark', 'pdfSystemName',
                            'avgScore', 'totalPassed', 'totalCount', 'tierLabel', 'tierBg', 'tierColor',
                            'serialNo'))
                ->setPaper('A4', 'landscape')
                ->setOptions($this->pdfOptions);

        $path = "certificates/{$school->id}/{$student->index_number}_certificate.pdf";
        $this->writePdf($pdf, $path);
        unset($pdf);

        $certificate->update([
            'file_path'    => $path,
            'status'       => 'generated',
            'generated_at' => now(),
        ]);

        app(AuditService::class)->log('certificate.generated', $certificate);
        return $certificate->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────

    public function generateTranscript(Transcript $transcript): Transcript
    {
        $student = $transcript->student->load(['class', 'academicYear', 'school', 'program']);
        $school  = $student->school;

        $this->deleteFile($transcript->file_path);

        $grades = \App\Models\Grade::where('student_id', $student->id)
            ->with(['subject:id,name,code', 'term:id,name,academic_year_id', 'term.academicYear:id,name', 'class:id,name,level,level_number'])
            ->orderBy('academic_year_id')
            ->orderBy('term_id')
            ->get()
            ->groupBy('term_id');

        // ── Term positions: rank each term by the student's aggregate vs classmates ──
        $termPositions = [];
        if ($student->class_id && $grades->isNotEmpty()) {
            $termIds = $grades->keys()->toArray();

            // One query: sum total_score per student per term for the whole class
            $classTermAggs = \App\Models\Grade::whereIn('term_id', $termIds)
                ->whereHas('student', fn($q) => $q
                    ->where('class_id', $student->class_id)
                    ->where('is_active', true))
                ->select('student_id', 'term_id', DB::raw('SUM(total_score) as term_agg'))
                ->groupBy('student_id', 'term_id')
                ->get()
                ->groupBy('term_id');

            foreach ($grades as $termId => $termGrades) {
                $studentAgg = $termGrades->sum('total_score');
                $termData   = $classTermAggs->get($termId, collect());
                $rank       = $termData->filter(fn($r) => $r->term_agg > $studentAgg)->count() + 1;
                $termPositions[$termId] = ['rank' => $rank, 'total' => $termData->count()];
            }
        }

        $verifyUrl = route('public.transcript', ['token' => $transcript->unique_token]);
        $qrCode    = $this->makeQr($verifyUrl);

        $logoData   = $this->getLogoData($school);
        $logoMime   = $this->logoMime ?? 'image/png';
        $photoData  = $this->getPhotoData($student);
        $passMark   = $school->passMark();
        $pdfSystemName = $school->pdfSystemName();

        // Build academic year range from the actual grades (transcript may span multiple years)
        $academicYearRange = $grades->map(fn($tg) => $tg->first()?->term?->academicYear?->name)
            ->filter()->unique()->values()->implode(' – ');
        if (empty($academicYearRange)) $academicYearRange = '—';

        $pdf = Pdf::loadView('admin.certificates.transcript-pdf',
                    compact('transcript', 'student', 'school', 'grades', 'qrCode', 'verifyUrl',
                            'logoData', 'logoMime', 'photoData', 'passMark', 'pdfSystemName',
                            'academicYearRange', 'termPositions'))
                ->setPaper('A4', 'portrait')
                ->setOptions($this->pdfOptions);

        $path = "transcripts/{$school->id}/{$student->index_number}_transcript.pdf";
        $this->writePdf($pdf, $path);
        unset($pdf, $grades);

        $transcript->update([
            'file_path'    => $path,
            'status'       => 'generated',
            'generated_at' => now(),
        ]);

        app(AuditService::class)->log('transcript.generated', $transcript);
        return $transcript->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private ?string $logoMime = null;

    private function getLogoData(\App\Models\School $school): ?string
    {
        if (!$school->logo) return null;
        $disk = Storage::disk('public');
        if (!$disk->exists($school->logo)) return null;

        $raw  = $disk->get($school->logo);
        $ext  = strtolower(pathinfo($school->logo, PATHINFO_EXTENSION));
        $this->logoMime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };

        return $this->compressImage($raw, 120, 120, $ext === 'png' ? 'png' : 'jpeg', 85)
            ?? base64_encode($raw);
    }

    private function getPhotoData(\App\Models\Student $student): ?string
    {
        if (!$student->passport_photo) return null;
        $disk = Storage::disk('public');
        $path = $student->passport_photo;
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!$disk->exists($path) || !in_array($ext, ['jpg','jpeg','png','gif','webp'])) return null;

        $raw   = $disk->get($path);
        $magic = substr($raw, 0, 4);
        $isReal = str_starts_with($magic, "\xFF\xD8")
               || str_starts_with($magic, "\x89PNG")
               || str_starts_with($magic, "GIF8");
        if (!$isReal) return null;

        return $this->compressImage($raw, 120, 150, 'jpeg', 65) ?? base64_encode($raw);
    }

    private function compressImage(string $raw, int $maxW, int $maxH, string $format, int $quality): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;

        $src = @imagecreatefromstring($raw);
        if (!$src) return null;

        $origW = imagesx($src);
        $origH = imagesy($src);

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

    private function writePdf(\Barryvdh\DomPDF\PDF $pdf, string $storagePath): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'doc_');
        try {
            file_put_contents($tmp, $pdf->output());
            Storage::put($storagePath, fopen($tmp, 'rb'));
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Generate a QR code and return a base64 data URI for use in an <img> tag.
     * Using <img src="data:image/svg+xml;base64,..."> is the most reliable
     * way to embed QR codes in DomPDF — inline SVG rendering is inconsistent.
     */
    private function makeQr(string $url): string
    {
        $svg = (string) QrCode::format('svg')->size(80)->generate($url);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::exists($path)) Storage::delete($path);
    }
}
