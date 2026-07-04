<?php
namespace App\Jobs;
use Illuminate\Support\Facades\Log;
use App\Models\BookBorrowing;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};

class SendOverdueBookSMSJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;

    public function handle(SmsService $sms): void {
        BookBorrowing::with(['book','student.primaryGuardian','student.school'])
            ->whereNull('returned_date')
            ->where('due_date', '<', today())
            ->where(fn($q) => $q->whereNull('overdue_sms_sent_at')->orWhere('overdue_sms_sent_at', '<', now()->subDays(3)))
            ->each(function(BookBorrowing $b) use ($sms) {
                $student  = $b->student;
                if (!$student) return;
                $guardian = $student->primaryGuardian;
                $school   = $student->school;
                $days     = now()->diffInDays($b->due_date);
                $fine     = $days * ($school->library_fine_rate ?? 1.00);

                $currency = $school->currency();
                $msg = "LIBRARY NOTICE from {$school->name}: {$student->full_name} has an overdue book '{$b->book->title}' ({$days} days overdue). Accumulated fine: {$currency} {$fine}. Return immediately.";

                $phone = $guardian?->phone_number ?? $student->contact;
                if ($phone) {
                    $sms->send($phone, $msg, $school);
                    $b->update(['overdue_sms_sent_at' => now()]);
                }
            });
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendOverdueBookSMSJob permanently failed: ' . $e->getMessage());
    }
}