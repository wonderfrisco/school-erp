<?php

namespace App\Services;

use App\Models\{Event, ExeatRequest, Guardian, Student, User};
use Illuminate\Support\Facades\{Log, Mail};
use Illuminate\Support\Str;

class ExeatService
{
    private SmsService $sms;

    public function __construct()
    {
        $this->sms = new SmsService();
    }

    public function createRequest(array $data, Student $student, ?User $requester = null, string $via = 'admin'): ExeatRequest
    {
        $termCount = ExeatRequest::termCountForStudent($student->id);
        $lateReturns = ExeatRequest::lateReturnCount($student->id);

        $riskFlag = 'none';
        if ($termCount >= 3) $riskFlag = 'frequent';
        if ($lateReturns >= 3) $riskFlag = 'habitual_late';

        $exeat = ExeatRequest::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'requested_by' => $requester?->id,
            'requested_via' => $via,
            'reason' => $data['reason'],
            'category' => $data['category'] ?? 'personal',
            'urgency' => $data['urgency'] ?? 'normal',
            'destination' => $data['destination'],
            'guardian_contact' => $data['guardian_contact'],
            'guardian_name' => $data['guardian_name'] ?? null,
            'depart_date' => $data['depart_date'],
            'depart_time' => $data['depart_time'] ?? null,
            'return_date' => $data['return_date'],
            'return_time' => $data['return_time'] ?? null,
            'status' => 'pending',
            'risk_flag' => $riskFlag,
            'qr_code' => strtoupper(Str::random(12)),
        ]);

        $this->notifyGuardians($exeat, 'request_created');
        $this->notifyApprovers($exeat);

        return $exeat;
    }

    public function approve(ExeatRequest $exeat, User $approver, ?string $notes = null): void
    {
        $exeat->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approver_notes' => $notes,
        ]);

        $this->notifyGuardians($exeat, 'approved');
        NotificationService::send($approver, 'exeat_approved', 'Exeat Approved',
            "Exeat for {$exeat->student->full_name} approved.", ['module' => 'exeat', 'priority' => 'success']);
    }

    public function deny(ExeatRequest $exeat, User $denier, ?string $notes = null): void
    {
        $exeat->update([
            'status' => 'denied',
            'approved_by' => $denier->id,
            'approved_at' => now(),
            'approver_notes' => $notes,
        ]);

        $this->notifyGuardians($exeat, 'denied');
    }

    public function markOut(ExeatRequest $exeat): void
    {
        $exeat->update(['status' => 'out', 'actual_depart_at' => now()]);
        $this->notifyGuardians($exeat, 'departed');
    }

    public function markReturned(ExeatRequest $exeat): void
    {
        $wasLate = $exeat->isOverdue();
        $exeat->update(['status' => 'returned', 'actual_return_at' => now()]);

        if ($wasLate) {
            $lateCount = ExeatRequest::lateReturnCount($exeat->student_id);
            if ($lateCount >= 3) {
                $exeat->update(['risk_flag' => 'habitual_late']);
            }
        }

        $this->notifyGuardians($exeat, 'returned');
    }

    public function checkOverdue(): int
    {
        $overdue = ExeatRequest::whereIn('status', ['out', 'approved'])
            ->where('return_date', '<', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($overdue as $exeat) {
            if ($exeat->isOverdue()) {
                $exeat->update(['status' => 'overdue']);
                $this->notifyGuardians($exeat, 'overdue');
                $this->notifyApprovers($exeat, 'overdue');
                $count++;
            }
        }

        return $count;
    }

    public function checkMissing(): int
    {
        $missing = ExeatRequest::where('status', 'overdue')
            ->where('return_date', '<', now()->subHours(48)->toDateString())
            ->get();

        $count = 0;
        foreach ($missing as $exeat) {
            $exeat->update(['status' => 'missing']);
            $this->notifyGuardians($exeat, 'missing');
            NotificationService::sendToSchoolAdmins('exeat_missing', 'MISSING: ' . $exeat->student->full_name,
                "{$exeat->student->full_name} has not returned from exeat. Expected: {$exeat->return_date->format('d M Y')}. Now 48+ hours overdue.",
                ['priority' => 'danger', 'module' => 'exeat', 'icon' => 'alert']);
            $count++;
        }

        return $count;
    }

    public function checkEscalation(): int
    {
        $pending = ExeatRequest::where('status', 'pending')
            ->whereNull('escalated_at')
            ->where('created_at', '<', now()->subHours(4))
            ->get();

        $count = 0;
        foreach ($pending as $exeat) {
            $exeat->update(['escalated_at' => now()]);
            $this->notifyApprovers($exeat, 'escalation');
            $count++;
        }

        return $count;
    }

    public function validateRequest(array $data, Student $student): array
    {
        $warnings = [];

        if (ExeatRequest::hasOverlap($student->id, $data['depart_date'], $data['return_date'])) {
            $warnings[] = 'Student already has an exeat covering these dates.';
        }

        $termCount = ExeatRequest::termCountForStudent($student->id);
        if ($termCount >= 3) {
            $warnings[] = "Student has had {$termCount} exeats this term (frequent).";
        }

        $lateReturns = ExeatRequest::lateReturnCount($student->id);
        if ($lateReturns >= 2) {
            $warnings[] = "Student has {$lateReturns} late return(s) on record.";
        }

        $examConflict = Event::where('event_type', 'exam')
            ->where('event_date', '<=', $data['return_date'])
            ->where(function ($q) use ($data) {
                $q->where('end_date', '>=', $data['depart_date'])
                  ->orWhere('event_date', '>=', $data['depart_date']);
            })->exists();
        if ($examConflict) {
            $warnings[] = 'Exeat overlaps with an exam period.';
        }

        return $warnings;
    }

    public function getEligibleApprovers(ExeatRequest $exeat): \Illuminate\Support\Collection
    {
        $student = $exeat->student;
        $schoolId = $student->school_id;

        return User::where('school_id', $schoolId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereIn('role', ['admin', 'super_admin'])
                  ->orWhereHas('roles', fn($r) => $r->whereIn('name', [
                      'housemaster', 'housemistress', 'senior_housemaster', 'senior_housemistress',
                  ]));
            })->get();
    }

    // ── Notifications ──

    private function notifyGuardians(ExeatRequest $exeat, string $event): void
    {
        $student = $exeat->student;
        $guardians = Guardian::where('student_id', $student->id)->get();
        $school = current_school();

        $messages = [
            'request_created' => "Dear Parent/Guardian, your ward {$student->full_name} has requested exeat from {$exeat->depart_date->format('d M Y')} to {$exeat->return_date->format('d M Y')}. Reason: {$exeat->reason}. Destination: {$exeat->destination}. Awaiting approval. - {$school?->name}",
            'approved' => "Your ward {$student->full_name}'s exeat request has been APPROVED" . ($exeat->approver ? " by {$exeat->approver->name}" : '') . ". Departing: {$exeat->depart_date->format('d M Y')}. Return: {$exeat->return_date->format('d M Y')}. - {$school?->name}",
            'denied' => "Your ward {$student->full_name}'s exeat request has been DENIED." . ($exeat->approver_notes ? " Reason: {$exeat->approver_notes}" : '') . " - {$school?->name}",
            'departed' => "Your ward {$student->full_name} has LEFT campus on exeat. Expected return: {$exeat->return_date->format('d M Y')}" . ($exeat->return_time ? " at {$exeat->return_time}" : '') . ". - {$school?->name}",
            'returned' => "Your ward {$student->full_name} has RETURNED to campus safely. - {$school?->name}",
            'overdue' => "ALERT: Your ward {$student->full_name} has NOT returned from exeat. Expected return was {$exeat->return_date->format('d M Y')}" . ($exeat->return_time ? " at {$exeat->return_time}" : '') . ". Please contact the school immediately. - {$school?->name}",
            'missing' => "URGENT: Your ward {$student->full_name} is now 48+ hours overdue from exeat. Expected return was {$exeat->return_date->format('d M Y')}. Please contact the school IMMEDIATELY. - {$school?->name}",
        ];

        $smsText = $messages[$event] ?? $messages['request_created'];

        $emailSubjects = [
            'request_created' => "Exeat Request - {$student->full_name}",
            'approved' => "Exeat Approved - {$student->full_name}",
            'denied' => "Exeat Denied - {$student->full_name}",
            'departed' => "Student Left Campus - {$student->full_name}",
            'returned' => "Student Returned - {$student->full_name}",
            'overdue' => "ALERT: Student Overdue - {$student->full_name}",
            'missing' => "URGENT: Student Missing - {$student->full_name}",
        ];

        foreach ($guardians as $guardian) {
            // SMS — always
            if ($guardian->phone_number) {
                try {
                    $sent = $this->sms->send($guardian->phone_number, $smsText, $school);
                    $exeat->update(['guardian_sms_status' => $sent ? 'sent' : 'failed']);
                } catch (\Throwable $e) {
                    $exeat->update(['guardian_sms_status' => 'failed']);
                    Log::warning("Exeat SMS failed: {$e->getMessage()}");
                }
            }

            // Email — always
            if ($guardian->email) {
                try {
                    Mail::raw($smsText, function ($msg) use ($guardian, $emailSubjects, $event, $school) {
                        $msg->to($guardian->email)->subject($emailSubjects[$event] ?? 'Exeat Notification');
                        if ($school?->email) $msg->replyTo($school->email);
                    });
                } catch (\Throwable $e) {
                    Log::warning("Exeat email failed: {$e->getMessage()}");
                }
            }
        }
    }

    private function notifyApprovers(ExeatRequest $exeat, string $type = 'new'): void
    {
        $approvers = $this->getEligibleApprovers($exeat);
        $student = $exeat->student;

        $title = $type === 'escalation'
            ? "Exeat Escalated: {$student->full_name}"
            : ($type === 'overdue' ? "Exeat Overdue: {$student->full_name}" : "New Exeat Request: {$student->full_name}");

        $message = $type === 'escalation'
            ? "Exeat request for {$student->full_name} has been pending for 4+ hours without action."
            : ($type === 'overdue' ? "{$student->full_name} has not returned from exeat (expected {$exeat->return_date->format('d M')})"
            : "{$student->full_name} requested exeat from {$exeat->depart_date->format('d M')} to {$exeat->return_date->format('d M')}. Reason: {$exeat->reason}");

        $priority = match ($type) {
            'overdue' => 'danger', 'escalation' => 'warning', default => 'info',
        };

        NotificationService::sendToMany($approvers, 'exeat_' . $type, $title, $message, [
            'priority' => $priority, 'module' => 'exeat', 'icon' => 'shield',
            'action_url' => route('admin.exeat.show', $exeat),
        ]);
    }
}
