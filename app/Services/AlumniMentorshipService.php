<?php

namespace App\Services;

use App\Jobs\SendAlumniBulkSmsJob;
use App\Models\Alumni;
use App\Models\AlumniMentor;
use App\Models\MentorshipRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alumni mentoring for current students.
 *
 * Safeguarding rules kept here:
 *  - students only see mentors staff have approved;
 *  - changing what students see (headline, about, fields) sends a mentor back for approval;
 *  - mentors see a student's first name and class, never their contact details;
 *  - a student sees the mentor's contact only once accepted, and only what the mentor chose to share.
 */
class AlumniMentorshipService
{
    public const MAX_OPEN_REQUESTS_PER_STUDENT = 3;

    // ── Mentor profile ───────────────────────────────────────────

    public function saveProfile(Alumni $alumni, array $data): AlumniMentor
    {
        $mentor = AlumniMentor::firstOrNew(['alumni_id' => $alumni->id]);

        $public = [
            'fields'   => array_values($data['fields']),
            'headline' => $data['headline'],
            'about'    => $data['about'] ?? null,
        ];
        $contentChanged = ! $mentor->exists
            || $mentor->fields != $public['fields']
            || $mentor->headline !== $public['headline']
            || $mentor->about !== $public['about'];

        $mentor->fill($public + [
            'school_id'    => $alumni->school_id,
            'max_mentees'  => (int) $data['max_mentees'],
            'share_phone'  => (bool) ($data['share_phone'] ?? false),
            'share_email'  => (bool) ($data['share_email'] ?? false),
            'is_accepting' => (bool) ($data['is_accepting'] ?? false),
        ]);

        // Suspended mentors stay suspended; anyone else is re-checked after editing public content.
        if ($contentChanged && $mentor->status !== 'suspended') {
            $mentor->status = 'pending';
            $mentor->review_note = null;
        }

        $mentor->save();

        return $mentor;
    }

    /** @return array{phone: ?string, email: ?string} */
    public function sharedContact(AlumniMentor $mentor): array
    {
        $alumni = $mentor->alumni;

        return [
            'phone' => $mentor->share_phone ? ($alumni?->phone_number ?: null) : null,
            'email' => $mentor->share_email ? ($alumni?->email ?: null) : null,
        ];
    }

    // ── Staff review ─────────────────────────────────────────────

    public function review(AlumniMentor $mentor, string $status, ?string $note, User $by): void
    {
        DB::transaction(function () use ($mentor, $status, $note, $by) {
            $mentor->update([
                'status'      => $status,
                'review_note' => $note,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ]);

            if ($status === 'suspended') {
                $mentor->requests()->where('status', 'pending')->update(['status' => 'cancelled', 'closed_at' => now(), 'closed_by' => $by->id]);
                $mentor->requests()->where('status', 'accepted')->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $by->id]);
            }
        });
    }

    // ── Requests ─────────────────────────────────────────────────

    public function request(Student $student, AlumniMentor $mentor, string $topic, string $message): MentorshipRequest
    {
        $visible = AlumniMentor::visibleToStudents()->whereKey($mentor->id)->exists();
        if (! $visible || ! $mentor->hasRoom()) {
            throw ValidationException::withMessages(['mentor' => 'This mentor is not taking new students right now.']);
        }

        $open = MentorshipRequest::open()->where('student_id', $student->id);
        if ((clone $open)->where('alumni_mentor_id', $mentor->id)->exists()) {
            throw ValidationException::withMessages(['mentor' => 'You already have a request with this mentor.']);
        }
        if ((clone $open)->count() >= self::MAX_OPEN_REQUESTS_PER_STUDENT) {
            throw ValidationException::withMessages(['mentor' => 'You can have at most '.self::MAX_OPEN_REQUESTS_PER_STUDENT.' open mentoring requests. Cancel one first.']);
        }

        $request = MentorshipRequest::create([
            'school_id'        => $mentor->school_id,
            'alumni_mentor_id' => $mentor->id,
            'student_id'       => $student->id,
            'topic'            => $topic,
            'message'          => $message,
            'status'           => 'pending',
        ]);

        $this->notifyMentor($mentor, $topic);

        return $request;
    }

    public function respond(MentorshipRequest $request, bool $accept, ?string $reply): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'This request has already been answered.']);
        }
        if ($accept && ! $request->mentor->hasRoom()) {
            throw ValidationException::withMessages(['request' => 'You have reached your limit of mentees. Raise it on your mentor profile, or end a mentorship first.']);
        }

        $request->update([
            'status'       => $accept ? 'accepted' : 'declined',
            'mentor_reply' => $reply !== null && trim($reply) !== '' ? trim($reply) : null,
            'responded_at' => now(),
        ]);
    }

    /** Student cancels a pending request, or either side ends an accepted one. */
    public function close(MentorshipRequest $request, ?User $by = null): void
    {
        if (! in_array($request->status, MentorshipRequest::OPEN_STATUSES, true)) {
            return;
        }

        $request->update([
            'status'    => $request->status === 'pending' ? 'cancelled' : 'closed',
            'closed_at' => now(),
            'closed_by' => $by?->id,
        ]);
    }

    private function notifyMentor(AlumniMentor $mentor, string $topic): void
    {
        $alumni = $mentor->alumni;
        $phone  = $alumni?->phone_number ? PhoneNumber::normalizeGhana((string) $alumni->phone_number) : null;
        if (! $phone || ! $alumni->school) {
            return;
        }

        $message = "A student at {$alumni->school->name} has asked you for mentoring ({$topic}). "
                 .'Reply on the alumni portal: '.route('alumni.mentoring', $alumni->school->slug);

        SendAlumniBulkSmsJob::dispatch($alumni->school_id, [$phone], $message)->afterCommit();
    }
}
