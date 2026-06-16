<?php
namespace App\Services;

use App\Models\{Student, School, Announcement};
use Illuminate\Support\Facades\{Mail, Log, DB};

class AdmissionNotificationService
{
    public function __construct(private SmsService $sms) {}

    // ── 1. Form submitted ─────────────────────────────────────────────────
    public function notifyFormSubmitted(Student $student): void
    {
        $school   = $this->school($student);
        $guardian = $this->primaryGuardian($student);
        $schoolName = $school?->name ?? '';

        // SMS → Parent 1 only
        if ($guardian?->phone_number) {
            $this->sendSms(
                $guardian->phone_number,
                "Dear {$guardian->name}, your ward {$student->full_name}'s admission form and documents have been submitted to {$schoolName}. The admissions office will review shortly.",
                $school
            );
        }

        // Email → Parent 1 only
        if ($guardian?->email) {
            $this->sendEmail(
                $guardian->email,
                "Admission Form Submitted — {$schoolName}",
                'emails.form-submitted',
                ['guardianName' => $guardian->name, 'student' => $student, 'school' => $school]
            );
        }

        // In-app notification → Student (via announcements)
        $this->inApp($student, $school,
            "Form Submitted Successfully",
            "Your admission form and all required documents have been submitted to {$schoolName}. The admissions office is currently reviewing your documents. You will be notified once a decision is made."
        );
    }

    // ── 2. All documents approved / admitted ──────────────────────────────
    public function notifyDocsApproved(Student $student): void
    {
        $school     = $this->school($student);
        $guardian   = $this->primaryGuardian($student);
        $schoolName = $school?->name ?? '';

        // SMS → Parent 1 only
        if ($guardian?->phone_number) {
            $this->sendSms(
                $guardian->phone_number,
                "Dear {$guardian->name}, all documents for {$student->full_name} have been approved. Your ward has been admitted to {$schoolName}. Congratulations!",
                $school
            );
        }

        // Email → Parent 1 only
        if ($guardian?->email) {
            $this->sendEmail(
                $guardian->email,
                "Documents Approved — Admission Confirmed | {$schoolName}",
                'emails.docs-approved',
                ['guardianName' => $guardian->name, 'student' => $student, 'school' => $school]
            );
        }

        // In-app → Student
        $this->inApp($student, $school,
            "All Documents Approved — Admission Confirmed!",
            "Congratulations! All required documents have been reviewed and approved. You have been officially admitted to {$schoolName}."
        );
    }

    // ── 3. Document(s) rejected ───────────────────────────────────────────
    public function notifyDocRejected(Student $student, array $rejectedDocs): void
    {
        $school     = $this->school($student);
        $guardian   = $this->primaryGuardian($student);
        $schoolName = $school?->name ?? '';
        $docNames   = implode(', ', array_column($rejectedDocs, 'name'));

        // SMS → Parent 1 only
        if ($guardian?->phone_number) {
            $this->sendSms(
                $guardian->phone_number,
                "Dear {$guardian->name}, {$docNames} submitted for {$student->full_name} was rejected by {$schoolName}. Please log in to the student portal and re-upload the corrected document(s).",
                $school
            );
        }

        // Email → Parent 1 only
        if ($guardian?->email) {
            $this->sendEmail(
                $guardian->email,
                "Document(s) Rejected — Action Required | {$schoolName}",
                'emails.doc-rejected',
                ['guardianName' => $guardian->name, 'student' => $student, 'school' => $school, 'rejectedDocs' => $rejectedDocs]
            );
        }

        // In-app → Student
        $reasons = collect($rejectedDocs)->map(fn($d) =>
            $d['name'] . ($d['reason'] ? ' — ' . $d['reason'] : '')
        )->join('; ');

        $this->inApp($student, $school,
            "Document(s) Rejected — Action Required",
            "The following document(s) have been rejected: {$reasons}. Please log in and re-upload the corrected file(s) to continue your admission."
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────
    private function school(Student $student): ?School
    {
        return $student->relationLoaded('school')
            ? $student->school
            : School::find($student->school_id);
    }

    private function primaryGuardian(Student $student)
    {
        $guardians = $student->relationLoaded('guardians')
            ? $student->guardians
            : $student->guardians()->get();

        return $guardians->where('priority', 'primary')->first()
            ?? $guardians->first();
    }

    private function sendSms(?string $phone, string $message, ?School $school): void
    {
        if (!$phone) return;
        try {
            $result = $this->sms->send($phone, $message, $school);
            Log::info("Notification SMS to [{$phone}]: " . ($result ? 'sent' : 'failed'));
        } catch (\Throwable $e) {
            Log::warning("Notification SMS failed [{$phone}]: " . $e->getMessage());
        }
    }

    private function sendEmail(?string $email, string $subject, string $view, array $data): void
    {
        if (!$email) {
            Log::warning("Notification email skipped: no email address for subject [{$subject}]");
            return;
        }
        try {
            if (isset($data['school']) && !$data['school']) {
                $data['school'] = (object)['name'=>'School','phone'=>null,'email'=>null];
            }
            $schoolName = $data['school']?->name ?? config('app.name');

            Log::info("Attempting email to [{$email}] via " . config('mail.default') . " host=" . config('mail.mailers.smtp.host'));

            Mail::send($view, $data, fn($m) => $m
                ->to($email)
                ->subject($subject)
                ->from(config('mail.from.address', 'noreply@school.edu.gh'), $schoolName)
            );

            Log::info("Email sent OK to [{$email}]: {$subject}");
        } catch (\Throwable $e) {
            Log::error("Email FAILED [{$email}]: " . $e->getMessage());
        }
    }

    private function inApp(Student $student, ?School $school, string $title, string $body): void
    {
        try {
            Announcement::create([
                'school_id'    => $student->school_id,
                'title'        => $title,
                'content'      => $body,
                'audience'     => 'students',
                'published_at' => now(),
                'created_by'   => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning("Notification in-app failed: " . $e->getMessage());
        }
    }
}
