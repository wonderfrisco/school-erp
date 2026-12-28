<?php

namespace App\Services;

use App\Models\{PtaMember, PtaMeeting, PtaMeetingAttendance, PtaDue, PtaDonation, PtaResolution, Term, School, User, Vote, VotePosition, VoteCandidate};
use App\Services\SmsService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PtaService
{
    public function __construct(private SmsService $sms) {}

    /**
     * Generate dues for all active members in one batch.
     */
    public function bulkGenerateDues(int $schoolId, float $amount, ?int $termId = null, string $dueType = 'per_child'): array
    {
        $termId = $termId ?? Term::where('is_active', true)->value('id');
        $batchId = Str::uuid()->toString();
        $members = PtaMember::where('school_id', $schoolId)->where('status', 'active')->get();

        $created = 0;
        $skipped = 0;
        foreach ($members as $member) {
            $existing = PtaDue::where('member_id', $member->id)->where('term_id', $termId)->where('school_id', $schoolId)->exists();
            if ($existing) { $skipped++; continue; }

            $dueAmount = $amount;
            if ($dueType === 'per_child') {
                $childCount = \App\Models\Student::where('is_active', true)
                    ->whereHas('parents', fn($q) => $q->where('users.id', $member->user_id))
                    ->count();
                $dueAmount = $amount * max(1, $childCount);
            }

            PtaDue::create([
                'school_id' => $schoolId, 'member_id' => $member->id, 'term_id' => $termId,
                'amount' => $dueAmount, 'status' => 'unpaid', 'batch_id' => $batchId,
            ]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped, 'batch_id' => $batchId, 'total_amount' => $amount * $created];
    }

    /**
     * Send meeting reminder SMS to all members.
     */
    public function sendMeetingReminder(PtaMeeting $meeting, ?School $school = null): int
    {
        $members = PtaMember::where('school_id', $meeting->school_id)->where('status', 'active')
            ->with('user')->get();

        $msg = "PTA MEETING REMINDER\n"
            . $meeting->title . "\n"
            . "Date: " . $meeting->meeting_date->format('l, d M Y') . "\n"
            . "Time: " . $meeting->timeRange() . "\n"
            . ($meeting->venue ? "Venue: {$meeting->venue}\n" : '')
            . "Please plan to attend.";

        $sent = 0;
        foreach ($members as $m) {
            $phone = $m->user?->phone;
            if ($phone && $this->sms->send($phone, $msg, $school)) {
                $sent++;
                PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('member_id', $m->id)
                    ->update(['reminder_sent' => true]);
            }
        }
        return $sent;
    }

    /**
     * Send dues reminder SMS to unpaid members.
     */
    public function sendDuesReminder(int $schoolId, ?int $termId = null, ?School $school = null): int
    {
        $termId = $termId ?? Term::where('is_active', true)->value('id');
        $unpaid = PtaDue::where('school_id', $schoolId)->where('term_id', $termId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('reminder_sent', false)
            ->with('member.user')
            ->get();

        $currency = $school?->currency() ?? 'GHS';
        $sent = 0;
        foreach ($unpaid as $due) {
            $phone = $due->member?->user?->phone;
            if (!$phone) continue;

            $balance = $due->amount - $due->paid_amount;
            $msg = "PTA DUES REMINDER\n"
                . "Dear " . ($due->member?->user?->name ?? 'Parent') . ",\n"
                . "Your PTA dues balance is {$currency} " . number_format($balance, 2) . ".\n"
                . ($due->paid_amount > 0 ? "Paid so far: {$currency} " . number_format($due->paid_amount, 2) . ".\n" : '')
                . "Please make payment at the earliest convenience. Thank you.";

            if ($this->sms->send($phone, $msg, $school)) {
                $due->update(['reminder_sent' => true]);
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * Send resolution notification after meeting.
     */
    public function sendResolutionNotification(PtaMeeting $meeting, ?School $school = null): int
    {
        $resolutions = $meeting->resolutions()->where('result', '!=', 'pending')->get();
        if ($resolutions->isEmpty()) return 0;

        $members = PtaMember::where('school_id', $meeting->school_id)->where('status', 'active')
            ->with('user')->get();

        $resList = $resolutions->map(fn($r, $i) => ($i + 1) . ". " . Str::limit($r->description, 60) . " — " . strtoupper($r->result))->implode("\n");

        $msg = "PTA MEETING RESOLUTIONS\n"
            . $meeting->title . " (" . $meeting->meeting_date->format('d M Y') . ")\n\n"
            . $resList;

        $sent = 0;
        foreach ($members as $m) {
            $phone = $m->user?->phone;
            if ($phone && $this->sms->send($phone, $msg, $school)) $sent++;
        }
        return $sent;
    }

    /**
     * Process RSVP response (from SMS webhook or manual).
     */
    public function processRsvp(int $meetingId, int $memberId, string $response): bool
    {
        $status = match (strtolower(trim($response))) {
            'yes', '1', 'y', 'attending' => 'yes',
            'no', '0', 'n', 'not attending' => 'no',
            'maybe', 'unsure' => 'maybe',
            default => null,
        };

        if (!$status) return false;

        PtaMeetingAttendance::where('meeting_id', $meetingId)->where('member_id', $memberId)
            ->update(['rsvp_status' => $status, 'rsvp_responded_at' => now()]);
        return true;
    }

    /**
     * Generate donation receipt number.
     */
    public function generateReceiptNumber(int $schoolId): string
    {
        $count = PtaDonation::where('school_id', $schoolId)->count();
        return 'PTA-DON-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Auto-Enrollment
    // ══════════════════════════════════════════════════════════════════

    /**
     * Auto-enroll all parents who have active students but aren't PTA members.
     */
    public function autoEnrollParents(int $schoolId): array
    {
        $existingUserIds = PtaMember::where('school_id', $schoolId)->pluck('user_id')->filter()->toArray();
        $enrolled = 0;

        // 1. Enroll guardians WITH user accounts
        $parentIds = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('students.is_active', true)
            ->where('students.school_id', $schoolId)
            ->whereNotNull('guardians.user_id')
            ->whereNotIn('guardians.user_id', $existingUserIds)
            ->distinct()
            ->pluck('guardians.user_id');

        foreach ($parentIds as $userId) {
            PtaMember::create([
                'school_id' => $schoolId, 'user_id' => $userId,
                'role' => 'member', 'status' => 'active', 'joined_at' => now(),
            ]);
            $enrolled++;
        }

        // 2. Enroll guardians WITHOUT user accounts — create user accounts first
        $guardiansWithoutAccount = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('students.is_active', true)
            ->where('students.school_id', $schoolId)
            ->whereNull('guardians.user_id')
            ->select('guardians.id as guardian_id', 'guardians.name', 'guardians.phone_number', 'guardians.email', 'guardians.occupation')
            ->distinct('guardians.phone_number')
            ->get();

        $createdAccounts = 0;
        $skipped = 0;
        foreach ($guardiansWithoutAccount as $g) {
            $phone = trim((string) $g->phone_number) ?: null;
            $email = trim((string) $g->email) ?: null;
            if (!$phone && !$email) { $skipped++; continue; }

            try {
                DB::transaction(function () use ($g, $phone, $email, $schoolId, &$enrolled, &$createdAccounts) {
                    // Match only on the identifiers we actually have — a NULL phone must
                    // never match every user whose phone is also NULL.
                    $existingUser = \App\Models\User::query()
                        ->where(function ($q) use ($phone, $email) {
                            if ($phone) $q->orWhere('phone', $phone)->orWhere('username', $phone);
                            if ($email) $q->orWhere('email', $email);
                        })
                        ->first();

                    if (!$existingUser) {
                        // users.email is required and unique. Guardians without an email get a
                        // reserved, non-deliverable placeholder (RFC 2606 ".invalid") so they can
                        // still be PTA members; they can use the parent portal once a real email is added.
                        $existingUser = \App\Models\User::create([
                            'school_id' => $schoolId,
                            'name'      => $g->name ?: 'Parent',
                            'email'     => $email ?: 'guardian-' . $g->guardian_id . '-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)) . '@no-email.invalid',
                            'phone'     => $phone,
                            'username'  => $phone ?: \Illuminate\Support\Str::slug($g->name ?: 'parent', '') . $g->guardian_id,
                            // Random password: parents set their own via "Forgot password" on the parent login.
                            'password'  => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::password(24)),
                            'role'      => 'parent',
                            'is_active' => true,
                            'force_password_change' => true,
                        ]);
                        $createdAccounts++;
                    }

                    DB::table('guardians')->where('id', $g->guardian_id)->update(['user_id' => $existingUser->id]);

                    if (!PtaMember::where('school_id', $schoolId)->where('user_id', $existingUser->id)->exists()) {
                        PtaMember::create([
                            'school_id' => $schoolId, 'user_id' => $existingUser->id,
                            'role' => 'member', 'status' => 'active', 'joined_at' => now(),
                            'occupation' => $g->occupation,
                        ]);
                        $enrolled++;
                    }
                });
            } catch (\Throwable $e) {
                // One bad guardian row must not abort the whole enrolment run.
                $skipped++;
                \Illuminate\Support\Facades\Log::warning("PTA auto-enroll skipped guardian {$g->guardian_id}: " . $e->getMessage());
            }
        }

        return [
            'enrolled' => $enrolled,
            'already_members' => count($existingUserIds),
            'accounts_created' => $createdAccounts,
            'skipped' => $skipped,
        ];
    }

    /**
     * Deactivate PTA members whose children have all graduated/left.
     */
    public function deactivateGraduated(int $schoolId): int
    {
        $members = PtaMember::where('school_id', $schoolId)->where('status', 'active')->with('user')->get();
        $deactivated = 0;

        foreach ($members as $member) {
            $hasActiveChild = DB::table('guardians')
                ->join('students', 'students.id', '=', 'guardians.student_id')
                ->where('guardians.user_id', $member->user_id)
                ->where('students.is_active', true)
                ->where('students.school_id', $schoolId)
                ->exists();

            if (!$hasActiveChild && !$member->isExecutive()) {
                $member->update(['status' => 'inactive']);
                $deactivated++;
            }
        }

        return $deactivated;
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Live Voting for Resolutions
    // ══════════════════════════════════════════════════════════════════

    /**
     * Create a live vote for a PTA resolution using the election module.
     */
    public function createResolutionVote(int $schoolId, PtaResolution $resolution, PtaMeeting $meeting): Vote
    {
        $vote = Vote::create([
            'school_id'        => $schoolId,
            'name'             => 'PTA Resolution: ' . Str::limit($resolution->description, 80),
            'description'      => "Resolution from meeting: {$meeting->title} ({$meeting->meeting_date->format('d M Y')})\n\n{$resolution->description}",
            'eligible_voters'  => 'parent',
            'is_open'          => true,
            'opened_at'        => now(),
            'created_by'       => auth()->id(),
        ]);

        $position = VotePosition::create([
            'school_id' => $schoolId,
            'vote_id'   => $vote->id,
            'name'      => 'Vote on Resolution',
        ]);

        // Create Yes/No/Abstain as "candidates"
        foreach (['Yes — I support this resolution', 'No — I oppose this resolution', 'Abstain'] as $option) {
            VoteCandidate::create([
                'school_id'        => $schoolId,
                'vote_position_id' => $position->id,
                'student_id'       => null,
                'manifesto'        => $option,
            ]);
        }

        return $vote;
    }

    /**
     * Sync vote results back to the resolution.
     */
    public function syncVoteResults(PtaResolution $resolution, Vote $vote): void
    {
        $position = $vote->positions()->first();
        if (!$position) return;

        $candidates = $position->candidates ?? VoteCandidate::where('vote_position_id', $position->id)->get();
        $results = DB::table('vote_results')->where('vote_position_id', $position->id)
            ->selectRaw('vote_candidate_id, COUNT(*) as cnt')
            ->groupBy('vote_candidate_id')->pluck('cnt', 'vote_candidate_id');

        $yes = 0; $no = 0; $abstain = 0;
        foreach ($candidates as $c) {
            $count = $results[$c->id] ?? 0;
            if (str_starts_with($c->manifesto, 'Yes')) $yes = $count;
            elseif (str_starts_with($c->manifesto, 'No')) $no = $count;
            else $abstain = $count;
        }

        $resolution->update([
            'votes_yes' => $yes, 'votes_no' => $no, 'votes_abstain' => $abstain,
            'result' => ($yes + $no > 0) ? ($yes > $no ? 'passed' : 'rejected') : 'pending',
        ]);
    }

    // ══════════════════════════════════════════════════════════════════
    // Phase 3: Executive Election Integration
    // ══════════════════════════════════════════════════════════════════

    /**
     * Create a PTA executive election using the election module.
     */
    public function createExecutiveElection(int $schoolId, array $positions = []): Vote
    {
        if (empty($positions)) {
            $positions = ['Chairman', 'Vice Chairman', 'Secretary', 'Treasurer', 'Financial Secretary', 'Organizer'];
        }

        $vote = Vote::create([
            'school_id'       => $schoolId,
            'name'            => 'PTA Executive Election ' . now()->format('Y'),
            'description'     => 'Election of PTA executive committee members for the ' . now()->format('Y/Y') . ' academic year.',
            'eligible_voters' => 'parent',
            'is_open'         => false,
            'created_by'      => auth()->id(),
        ]);

        foreach ($positions as $pos) {
            VotePosition::create([
                'school_id' => $schoolId,
                'vote_id'   => $vote->id,
                'name'      => 'PTA ' . $pos,
            ]);
        }

        return $vote;
    }

    /**
     * After election closes, update PTA member roles based on winners.
     */
    public function applyElectionResults(Vote $vote, int $schoolId): int
    {
        $roleMap = [
            'chairman' => 'chairman', 'vice chairman' => 'vice_chairman',
            'secretary' => 'secretary', 'treasurer' => 'treasurer',
            'financial secretary' => 'financial_secretary', 'organizer' => 'organizer',
        ];

        // Reset all current executives to member
        PtaMember::where('school_id', $schoolId)->where('role', '!=', 'member')->update(['role' => 'member']);

        $updated = 0;
        foreach ($vote->positions as $position) {
            if (!$position->winner_candidate_id) continue;
            $candidate = VoteCandidate::find($position->winner_candidate_id);
            if (!$candidate || !$candidate->student_id) continue;

            // student_id field is reused for user_id in parent elections
            $posName = strtolower(str_replace('PTA ', '', $position->name));
            $role = $roleMap[$posName] ?? null;
            if (!$role) continue;

            $member = PtaMember::where('school_id', $schoolId)->where('user_id', $candidate->student_id)->first();
            if ($member) {
                $member->update(['role' => $role, 'term_of_office' => now()->format('Y') . '-' . now()->addYear()->format('Y')]);
                $updated++;
            }
        }

        return $updated;
    }
}
