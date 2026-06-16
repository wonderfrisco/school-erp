<?php
namespace App\Jobs;

use App\Models\Student;
use App\Services\ReportCardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\Log;

class GenerateSingleReportCardJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 90;  // one student should never take more than 90s

    public function __construct(
        private int $studentId,
        private int $termId,
        private int $academicYearId,
    ) {}

    public function handle(ReportCardService $service): void
    {
        $student = Student::with(['class', 'house', 'school', 'program'])
            ->findOrFail($this->studentId);

        $service->generateSingle($student, $this->termId, $this->academicYearId);
    }

    public function failed(\Throwable $e): void
    {
        Log::warning("GenerateSingleReportCardJob failed for student {$this->studentId}: {$e->getMessage()}");
    }
}
