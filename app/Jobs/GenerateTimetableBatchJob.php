<?php

namespace App\Jobs;

use App\Models\{SchoolClass, TimetableBatchJob, TimetableSlot, TimetableSubjectRequirement};
use App\Services\TimetableService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateTimetableBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;
    public int $tries   = 1; // no retries — partial results would leave corrupted state

    public function __construct(
        public readonly int    $schoolId,
        public readonly array  $classIds,
        public readonly string $batchKey,
        public readonly int    $userId,
    ) {}

    public function handle(TimetableService $service): void
    {
        $batch = TimetableBatchJob::where('batch_key', $this->batchKey)->first();

        $results = [];

        // Sort classes hardest-first (most period requirements) so the solver
        // has the widest option space when placing the most constrained classes.
        $classReqCounts = TimetableSubjectRequirement::whereIn('class_id', $this->classIds)
            ->selectRaw('class_id, SUM(periods_per_week) as total_periods, COUNT(*) as req_count')
            ->groupBy('class_id')
            ->get()
            ->keyBy('class_id');

        $sorted = collect($this->classIds)
            ->sortByDesc(fn($id) => (int) ($classReqCounts[$id]->total_periods ?? 0))
            ->values();

        // Pre-load all existing slots, grouped by period_id-day key so autoGenerate()
        // can do O(1) conflict checks via ->get($key). Re-fetched after each class so
        // newly placed slots are visible to subsequent classes in the same batch.
        $loadOtherSlots = fn() => TimetableSlot::where('school_id', $this->schoolId)
            ->get(['teacher_id', 'room_id', 'period_id', 'day'])
            ->groupBy(fn($s) => $s->period_id . '-' . $s->day);

        $otherSlots = $loadOtherSlots();

        foreach ($sorted as $i => $classId) {
            $class     = SchoolClass::find($classId);
            $className = $class?->name ?? "Class #{$classId}";

            // Persist progress to DB so the polling endpoint is Redis-independent
            $batch?->markRunning($i + 1, $className);

            $reqCount = (int) ($classReqCounts[$classId]->req_count ?? 0);
            if ($reqCount === 0) {
                $results[] = [
                    'class'    => $className,
                    'status'   => 'skipped',
                    'message'  => 'No requirements configured',
                    'assigned' => 0,
                    'total'    => 0,
                ];
                continue;
            }

            try {
                $result = $service->autoGenerate($classId, $this->schoolId, $otherSlots);

                // Reload from DB so the next class sees these newly placed slots.
                $otherSlots = $loadOtherSlots();

                $results[] = [
                    'class'    => $className,
                    'status'   => empty($result['failed']) ? 'success' : 'partial',
                    'message'  => $result['message'],
                    'assigned' => $result['assigned'] ?? 0,
                    'total'    => $result['total']    ?? 0,
                    'failed'   => $result['failed']   ?? [],
                ];
            } catch (\Throwable $e) {
                Log::error("GenerateTimetableBatchJob: error for class {$className}", [
                    'class_id'  => $classId,
                    'school_id' => $this->schoolId,
                    'error'     => $e->getMessage(),
                ]);
                $results[] = [
                    'class'    => $className,
                    'status'   => 'error',
                    'message'  => $e->getMessage(),
                    'assigned' => 0,
                    'total'    => 0,
                ];
            }
        }

        $successCount  = collect($results)->where('status', 'success')->count();
        $partialCount  = collect($results)->where('status', 'partial')->count();
        $errorCount    = collect($results)->whereIn('status', ['error', 'skipped'])->count();
        $totalAssigned = collect($results)->sum('assigned');

        $summary = "{$successCount} fully scheduled, {$partialCount} with gaps, {$errorCount} skipped/errors. {$totalAssigned} slots placed.";

        $batch?->markDone($results, $summary);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('GenerateTimetableBatchJob permanently failed', [
            'batch_key' => $this->batchKey,
            'school_id' => $this->schoolId,
            'error'     => $e->getMessage(),
            'trace'     => $e->getTraceAsString(),
        ]);

        TimetableBatchJob::where('batch_key', $this->batchKey)
            ->first()
            ?->markFailed($e->getMessage());
    }
}
