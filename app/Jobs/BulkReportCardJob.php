<?php
namespace App\Jobs;
use App\Models\Student;
use App\Services\ReportCardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\{Cache,Storage,Log};
use ZipArchive;

/**
 * @deprecated Use GenerateSingleReportCardJob dispatched per-student instead.
 *
 * This class loaded ALL students into memory at once, causing OOM on large classes.
 * It is kept only to allow any already-queued jobs to drain gracefully.
 * New code must dispatch GenerateSingleReportCardJob for each student individually
 * (see ReportCardController::generateBulk and ReportCardService::dispatchBulk).
 */
class BulkReportCardJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(
        private int $classId,
        private int $termId,
        private int $academicYearId,
        private int $userId
    ) {}

    public function handle(ReportCardService $service): void {
        $cacheKey = "bulk_reports_{$this->classId}_{$this->termId}_{$this->userId}";
        $students = Student::where('class_id', $this->classId)->where('is_active', true)->get();
        $paths = [];

        foreach ($students as $student) {
            try {
                $rc = $service->generateSingle($student, $this->termId, $this->academicYearId);
                $paths[] = Storage::path($rc->file_path);
            } catch (\Throwable $e) {
                Log::warning("Report card failed for student {$student->id}: {$e->getMessage()}");
            }
        }

        // Zip all PDFs
        $zipPath = storage_path("app/private/reports/bulk_{$this->classId}_{$this->termId}.zip");
        @mkdir(dirname($zipPath), 0755, true);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    $zip->addFile($path, basename($path));
                }
            }
            $zip->close();
        }

        Cache::put($cacheKey, ['done' => true, 'count' => count($paths), 'zip' => $zipPath], 7200);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('BulkReportCardJob permanently failed: ' . $e->getMessage());
    }
}