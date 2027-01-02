<?php
namespace App\Services;

use App\Models\{Attendance, Grade, ReportCard, Student, Term, AcademicYear};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ReportCardService
{
    /** Cached compressed logo per school to avoid re-compressing on every student in bulk */
    private array $logoCache = [];

    // â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
    // PUBLIC API
    // â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€

    /**
     * Generate + store a single student's report card.
     * Returns the updated ReportCard model.
     */
    public function generateSingle(Student $student, int $termId, int $academicYearId): ReportCard
    {
        $data = $this->collectData($student, $termId, $academicYearId);
        $pdf  = $this->buildPdf($data);

        $path = $this->storagePath($student, $data['year'], $data['term']);
        $this->writePdf($pdf, $path);

        return ReportCard::updateOrCreate(
            ['student_id' => $student->id, 'term_id' => $termId, 'academic_year_id' => $academicYearId],
            [
                'school_id'    => $student->school_id,
                'class_id'     => $student->class_id,
                'file_path'    => $path,
                'generated_at' => now(),
            ]
        );
    }

    /**
     * Render a PDF on-demand without saving "" used for preview/download
     * when no stored file exists. Returns the raw PDF bytes.
     */
    public function renderOnDemand(ReportCard $reportCard): string
    {
        $student = $reportCard->student->load(['class', 'house', 'school', 'program']);
        $data    = $this->collectData($student, $reportCard->term_id, $reportCard->academic_year_id);

        // Inject saved remarks from the ReportCard row
        $data['classTeacherRemark'] = $reportCard->class_teacher_remark;
        $data['headmasterRemark']   = $reportCard->headmaster_remark;

        return $this->buildPdf($data)->output();
    }

    /**
     * Dispatch one job per student for bulk generation.
     * Avoids loading the whole class in one PHP process.
     */
    public function generateBulkForClass(int $classId, int $termId, int $academicYearId): void
    {
        Student::where('class_id', $classId)
            ->where('is_active', true)
            ->pluck('id')
            ->each(fn($id) =>
                \App\Jobs\GenerateSingleReportCardJob::dispatch($id, $termId, $academicYearId)
                    ->onQueue(config('school-erp.queues.reports', 'reports'))
            );
    }

    /**
     * Publish all report cards for the given student IDs + term + year.
     * Returns the count of records updated.
     */
    public function publish(array $studentIds, int $termId, int $academicYearId): int
    {
        return ReportCard::whereIn('student_id', $studentIds)
            ->where('term_id', $termId)
            ->where('academic_year_id', $academicYearId)
            ->whereNotNull('file_path')
            ->update([
                'published_at' => now(),
                'published_by' => auth()->id(),
            ]);
    }

    /**
     * Delete the stored PDF file for a report card.
     */
    public function deleteStoredFile(ReportCard $reportCard): void
    {
        if ($reportCard->file_path && Storage::exists($reportCard->file_path)) {
            Storage::delete($reportCard->file_path);
        }
    }

    /**
     * Delete stored PDFs for report cards from terms older than $years years.
     * Returns count of files deleted.
     */
    public function cleanOldFiles(int $years = 2): int
    {
        $deleted = 0;

        ReportCard::whereNotNull('file_path')
            ->whereHas('term', fn($q) =>
                $q->where('end_date', '<', now()->subYears($years))
            )
            ->chunk(100, function ($cards) use (&$deleted) {
                foreach ($cards as $card) {
                    if ($card->file_path && Storage::exists($card->file_path)) {
                        Storage::delete($card->file_path);
                        $deleted++;
                    }
                    $card->update(['file_path' => null, 'generated_at' => null]);
                }
            });

        return $deleted;
    }

    // â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
    // PRIVATE HELPERS
    // â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€

    /**
     * Collect all data needed to render a PDF.
     * Single source of truth "" used by both generateSingle and renderOnDemand.
     */
    private function collectData(Student $student, int $termId, int $academicYearId): array
    {
        $term   = Term::findOrFail($termId);
        $year   = AcademicYear::findOrFail($academicYearId);
        $school = $student->school;

        // â"€â"€ School grading settings (read once, cached in model) â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
        $passMark   = $school->passMark();
        $caWeight   = $school->caWeight();
        $examWeight = $school->examWeight();

        // ── Grades ───────────────────────────────────────────────────────────────
        $grades = Grade::where('student_id', $student->id)
            ->where('term_id', $termId)
            ->where('academic_year_id', $academicYearId)
            ->with('subject')
            ->get();

        // Enrich each grade with subject_type so the PDF can correctly group
        // Core vs Elective subjects. Resolution order:
        //   1. student_subjects (per-student, most specific)
        //   2. class_subjects   (curriculum-level, for imported/legacy students)
        //   3. name-based fallback ('core' in name → 'core', else 'elective_group')
        $studentSubjectTypes = \DB::table('student_subjects')
            ->where('student_id', $student->id)
            ->pluck('subject_type', 'subject_id');

        $subjectIdsWithoutType = $grades
            ->pluck('subject_id')
            ->reject(fn($id) => $studentSubjectTypes->has($id))
            ->unique()->values();

        $classSubjectTypes = $subjectIdsWithoutType->isNotEmpty()
            ? \DB::table('class_subjects')
                ->where('class_id', $student->class_id)
                ->whereIn('subject_id', $subjectIdsWithoutType)
                ->pluck('subject_type', 'subject_id')
            : collect();

        $grades->each(function ($g) use ($studentSubjectTypes, $classSubjectTypes) {
            $g->subject_type = $studentSubjectTypes->get($g->subject_id)
                ?? $classSubjectTypes->get($g->subject_id)
                ?? (str_contains(strtolower($g->subject?->name ?? ''), 'core') ? 'core' : 'elective_group');
        });

        // â"€â"€ Class position (one query, cached if called multiple times) â"€â"€â"€â"€â"€â"€â"€
        $classAggregates = Grade::where('class_id', $student->class_id)
            ->where('term_id', $termId)
            ->where('academic_year_id', $academicYearId)
            ->selectRaw('student_id, SUM(total_score) as agg')
            ->groupBy('student_id')
            ->orderByDesc('agg')
            ->pluck('agg', 'student_id');

        $myAgg         = $classAggregates->get($student->id);
        $classPosition = $myAgg !== null
            ? $classAggregates->filter(fn($a) => $a > $myAgg)->count() + 1
            : null;
        $classSize = $classAggregates->count();

        // â"€â"€ Existing remarks â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
        $existing = ReportCard::where('student_id', $student->id)
            ->where('term_id', $termId)
            ->where('academic_year_id', $academicYearId)
            ->first();

        // â"€â"€ Attendance (pre-computed "" keeps DB queries out of the template) â"€â"€
        $attRows   = Attendance::where('student_id', $student->id)
            ->where('term_id', $termId)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');
        $present   = (int) ($attRows['present'] ?? 0);
        $absent    = (int) ($attRows['absent']  ?? 0);
        $late      = (int) ($attRows['late']    ?? 0);
        // School days from the academic calendar (weekdays in term, less
        // holidays and breaks), counted up to today for a term in progress.
        $calendar  = app(AcademicCalendarService::class)->forSchool($school);
        $totalDays = $calendar->termSchoolDays($term, today());
        if ($totalDays < ($present + $absent + $late)) {
            $totalDays = $present + $absent + $late;
        }
        $attendanceData = compact('present', 'absent', 'late', 'totalDays');
        $reopeningDate  = $calendar->reopeningDate($term);

        // ── Verification QR (checks the card is genuine) ──────────────────────
        if (!$existing) {
            $existing = ReportCard::create([
                'student_id'       => $student->id,
                'term_id'          => $termId,
                'academic_year_id' => $academicYearId,
                'school_id'        => $student->school_id,
                'class_id'         => $student->class_id,
            ]);
        }
        if (!$existing->verify_code) {
            $existing->forceFill(['verify_code' => ReportCard::newVerifyCode()])->save();
        }
        $verifyUrl = route('verify.report-card', $existing->verify_code);
        $verifyQr  = null;
        if ($school->getSetting('report_card_verify_qr', 'true') !== 'false') {
            try {
                $verifyQr = app(IdCardService::class)->makeQr($verifyUrl);
            } catch (\Throwable) {
                $verifyQr = null;
            }
        }

        // ── Progress across terms ─────────────────────────────────────────────
        $progress = $school->getSetting('report_card_progress', 'true') !== 'false'
            ? app(StudentProgressService::class)->history($student, $termId, 6)
            : [];

        // â"€â"€ Compressed images â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
        $logoData  = $this->getLogoData($school);
        $logoMime  = $this->logoCache[$school->id]['mime'] ?? 'image/png';
        $photoData = $this->getPhotoData($student);

        return compact(
            'student', 'grades', 'term', 'year', 'school',
            'classPosition', 'classSize',
            'attendanceData', 'logoData', 'logoMime', 'photoData',
            'passMark', 'caWeight', 'examWeight',
            'reopeningDate', 'verifyUrl', 'verifyQr', 'progress',
        ) + [
            'classTeacherRemark' => $existing?->class_teacher_remark,
            'headmasterRemark'   => $existing?->headmaster_remark,
        ];
    }

    /**
     * Build the DomPDF object from collected data.
     */
    private function buildPdf(array $data): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('admin.reports.report-card-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'dpi'                  => 96,
                'compress'             => true,
                'isRemoteEnabled'      => false,
                'isHtml5ParserEnabled' => true,
                // Margins are handled via CSS padding on .page "" more reliable across DomPDF versions
            ]);
    }

    /**
     * Write PDF to storage via temp file to avoid holding the full string in memory.
     */
    private function writePdf(\Barryvdh\DomPDF\PDF $pdf, string $storagePath): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rc_');
        try {
            file_put_contents($tmp, $pdf->output());
            Storage::put($storagePath, fopen($tmp, 'rb'));
        } finally {
            @unlink($tmp);
            unset($pdf); // free DomPDF memory immediately
        }
    }

    /**
     * Build the storage path for a report card PDF.
     */
    private function storagePath(Student $student, AcademicYear $year, Term $term): string
    {
        // Sanitise names for filesystem safety
        $y = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $year->name);
        $t = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $term->name);
        return "reports/{$student->school_id}/{$y}/{$t}/{$student->index_number}.pdf";
    }

    /**
     * Get compressed + base64-encoded school logo.
     * Cached in memory per school_id for bulk generation.
     */
    private function getLogoData(\App\Models\School $school): ?string
    {
        if (!$school->logo) return null;

        if (isset($this->logoCache[$school->id])) {
            return $this->logoCache[$school->id]['data'];
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($school->logo)) return null;

        $raw  = $disk->get($school->logo);
        $ext  = strtolower(pathinfo($school->logo, PATHINFO_EXTENSION));
        $mime = match($ext) { 'jpg','jpeg' => 'image/jpeg', 'gif' => 'image/gif', default => 'image/png' };

        // Resize to max 120Ã—120 "" logos don't need to be larger in a PDF
        $data = $this->compressImage($raw, 120, 120, $ext === 'png' ? 'png' : 'jpeg', 85);
        if (!$data) $data = base64_encode($raw); // fallback if GD unavailable

        $this->logoCache[$school->id] = ['data' => $data, 'mime' => $mime];
        return $data;
    }

    /**
     * Get compressed + base64-encoded student passport photo.
     */
    private function getPhotoData(Student $student): ?string
    {
        if (!$student->passport_photo) return null;

        $disk = Storage::disk('public');
        $path = $student->passport_photo;
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!$disk->exists($path) || !in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            return null;
        }

        $raw   = $disk->get($path);
        $magic = substr($raw, 0, 4);

        // Reject non-image files (screenshots etc.) via magic bytes
        $isReal = str_starts_with($magic, "\xFF\xD8")   // JPEG
               || str_starts_with($magic, "\x89PNG")    // PNG
               || str_starts_with($magic, "GIF8");      // GIF

        if (!$isReal) return null;

        // Resize to passport dimensions: 120Ã—150 at 65% quality
        return $this->compressImage($raw, 120, 150, 'jpeg', 65)
            ?? base64_encode($raw);
    }

    /**
     * Resize and compress an image using GD.
     * Returns base64-encoded compressed image, or null if GD unavailable.
     */
    private function compressImage(string $raw, int $maxW, int $maxH, string $format, int $quality): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;

        $src = @imagecreatefromstring($raw);
        if (!$src) return null;

        $origW = imagesx($src);
        $origH = imagesy($src);

        // Skip resize if already small enough
        if ($origW <= $maxW && $origH <= $maxH) {
            // $src freed automatically (GdImage object, PHP 8.0+)
            return base64_encode($raw);
        }

        $ratio = min($maxW / $origW, $maxH / $origH);
        $newW  = max(1, (int) round($origW * $ratio));
        $newH  = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);

        // Preserve transparency for PNG
        if ($format === 'png') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        // $src freed automatically when it goes out of scope

        ob_start();
        match($format) {
            'png'   => imagepng($dst, null, min(9, (int) round((100 - $quality) / 11))),
            default => imagejpeg($dst, null, $quality),
        };
        $compressed = ob_get_clean();
        // $dst freed automatically when it goes out of scope

        return base64_encode($compressed);
    }
}

