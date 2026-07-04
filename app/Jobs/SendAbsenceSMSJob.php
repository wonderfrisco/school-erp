<?php
namespace App\Jobs;
use Illuminate\Support\Facades\Log;
use App\Models\Attendance;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Carbon\Carbon;

class SendAbsenceSMSJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;

    public function __construct(private Attendance $attendance) {}

    public function handle(SmsService $sms): void {
        $att = $this->attendance->load(['student.primaryGuardian','student.school']);
        $student  = $att->student;
        $guardian = $student->primaryGuardian;
        $school   = $student->school;

        if (!$guardian?->phone_number) return;

        $date = Carbon::parse($att->date)->format('d/m/Y');
        $msg = "Dear Parent/Guardian, {$student->full_name} (Index: {$student->index_number}) was ABSENT from {$school->name} on {$date}. Please contact the school if this is in error. Tel: {$school->phone}";

        $sms->send($guardian->phone_number, $msg, $school);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendAbsenceSMSJob permanently failed: student=$this->attendanceId: ' . $e->getMessage());
    }
}