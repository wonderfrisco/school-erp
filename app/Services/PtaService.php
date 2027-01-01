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
     * Bill the chosen parents (all active members, or groups such as Form 1 or
     * day students) for the term: $amount for each current child they are the
     * first guardian of, counting only children in the chosen groups (a parent
     * with 3 children pays 3 × $amount). Only first guardians have accounts, so
     * each child is billed once. Parents who already have a bill with the same
     * name this term are skipped, so billing twice never doubles anyone.
     */
    public function bulkGenerateDues(int $schoolId, float $amount, ?int $termId = null, ?array $audience = null, ?string $label = null): array
    {
        $termId  = $termId ?? Term::where('is_active', true)->value('id');
        $label   = PtaDue::normalLabel($label);
        $batchId = Str::uuid()->toString();
        $plan    = $this->billPlan($schoolId, $termId, $audience, $label);

        $created = 0;
        $total   = 0.0;
        $now     = now();
        foreach (array_chunk($plan['bill'], 500) as $chunk) {
            $rows = array_map(function ($m) use ($amount, $schoolId, $termId, $label, $batchId, $now, &$total) {
                $due = round($amount * $m['children'], 2);
                $total += $due;

                return [
                    'school_id' => $schoolId, 'member_id' => $m['id'], 'term_id' => $termId, 'label' => $label,
                    'amount' => $due, 'paid_amount' => 0, 'status' => 'unpaid', 'batch_id' => $batchId,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }, $chunk);
            PtaDue::insert($rows);
            $created += count($rows);
        }

        return ['created' => $created, 'skipped' => $plan['skipped'], 'batch_id' => $batchId, 'total_amount' => round($total, 2)];
    }

    /**
     * Who a bill would charge: [bill => [[id, children], ...], skipped => n, children => n].
     * A parent counts at least one child (e.g. named on the list with no child in the groups).
     */
    public function billPlan(int $schoolId, ?int $termId, ?array $audience, ?string $label): array
    {
        $audienceService = app(PtaAudienceService::class);
        $label = PtaDue::normalLabel($label);
        $alreadyBilled = PtaDue::withoutGlobalScopes()->where('school_id', $schoolId)
            ->when($termId, fn ($q) => $q->where('term_id', $termId), fn ($q) => $q->whereNull('term_id'))
            ->when($label, fn ($q) => $q->where('label', $label), fn ($q) => $q->whereNull('label'))
            ->pluck('member_id')->flip();
        $childCounts = $audienceService->childCounts($schoolId, $audience);

        $bill = [];
        $skipped = 0;
        foreach ($audienceService->members($schoolId, $audience)->get(['pta_members.id', 'pta_members.user_id']) as $m) {
            if (isset($alreadyBilled[$m->id])) {
                $skipped++;
                continue;
            }
            $bill[] = ['id' => $m->id, 'children' => max(1, (int) ($childCounts[$m->user_id] ?? 0))];
        }

        return ['bill' => $bill, 'skipped' => $skipped, 'children' => array_sum(array_column($bill, 'children'))];
    }

    /** SMS recipients per background job. */
    private const SMS_BATCH = 100;

    /**
     * Queue a meeting reminder SMS to every parent on the meeting's list who
     * has a phone (or only the rows given, e.g. parents just added).
     * Returns how many messages were queued.
     */
    public function sendMeetingReminder(PtaMeeting $meeting, ?School $school = null, ?string $stage = null, ?array $onlyAttendanceIds = null): int
    {
        \App\Models\PtaMeetingAttendance::ensureTokens($meeting->id);

        $when = match ($stage) {
            'day' => 'TODAY',
            '2d' => 'in 2 days',
            '7d' => 'next week',
            default => null,
        };
        $head = "PTA MEETING" . ($when ? " {$when}" : ' REMINDER') . "\n"
            . $meeting->title . "\n"
            . $meeting->meeting_date->format('D d M Y') . ', ' . $meeting->timeRange()
            . ($meeting->venue ? " at {$meeting->venue}" : '') . "\n";

        $query = DB::table('pta_members')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->join('pta_meeting_attendance as a', function ($j) use ($meeting) {
                $j->on('a.member_id', '=', 'pta_members.id')->where('a.meeting_id', '=', $meeting->id);
            })
            ->where('pta_members.school_id', $meeting->school_id)
            ->where('pta_members.status', 'active')
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            // once someone has said they can't come, scheduled reminders leave them alone
            ->when($stage, fn ($q) => $q->where('a.rsvp_status', '!=', 'no'))
            // only the parents just added to the guest list
            ->when($onlyAttendanceIds !== null, fn ($q) => $q->whereIn('a.id', $onlyAttendanceIds ?: [0]))
            ->select(['pta_members.id', 'users.phone', 'a.id as attendance_id', 'a.token', 'a.rsvp_status']);

        $pass = ($school ?? School::find($meeting->school_id))?->ptaOption('show_pass') ?? true;

        return $this->queueSms($meeting->school_id, $query, fn ($r) => [
            $r->phone,
            $head . ($r->rsvp_status === 'yes'
                ? ($pass ? 'Your entry pass: ' : 'Details: ')
                : ($pass ? 'Reply & entry pass: ' : 'Please reply: ')) . route('pta.invite', $r->token),
            $r->attendance_id,
        ], null, 'pta_meeting_attendance');
    }

    /**
     * Tell everyone on a meeting's list that its date, time or venue changed,
     * each with their own link. Returns how many were queued.
     */
    public function sendMeetingChange(PtaMeeting $meeting, ?School $school = null): int
    {
        \App\Models\PtaMeetingAttendance::ensureTokens($meeting->id);
        $head = "PTA MEETING CHANGED\n" . $meeting->title . "\n"
            . 'Now: ' . $meeting->meeting_date->format('D d M Y') . ', ' . $meeting->timeRange()
            . ($meeting->venue ? " at {$meeting->venue}" : '') . "\n";
        $pass = ($school ?? School::find($meeting->school_id))?->ptaOption('show_pass') ?? true;

        $query = DB::table('pta_members')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->join('pta_meeting_attendance as a', fn ($j) => $j->on('a.member_id', '=', 'pta_members.id')->where('a.meeting_id', '=', $meeting->id))
            ->where('pta_members.school_id', $meeting->school_id)
            ->where('pta_members.status', 'active')
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            ->select(['pta_members.id', 'users.phone', 'a.token']);

        return $this->queueSms($meeting->school_id, $query, fn ($r) => [
            $r->phone, $head . ($pass ? 'Reply & entry pass: ' : 'Please reply: ') . route('pta.invite', $r->token), null,
        ], null);
    }

    /**
     * Text the members who didn't come: a short summary plus their personal
     * link to the minutes and resolutions. Returns how many were queued.
     */
    public function sendAbsenteeFollowUp(PtaMeeting $meeting, string $message): int
    {
        \App\Models\PtaMeetingAttendance::ensureTokens($meeting->id);

        $query = DB::table('pta_members')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->join('pta_meeting_attendance as a', function ($j) use ($meeting) {
                $j->on('a.member_id', '=', 'pta_members.id')->where('a.meeting_id', '=', $meeting->id);
            })
            ->where('pta_members.school_id', $meeting->school_id)
            ->where('pta_members.status', 'active')
            ->where('a.attended', false)
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            ->select(['pta_members.id', 'users.phone', 'a.token']);

        return $this->queueSms($meeting->school_id, $query, fn ($r) => [
            $r->phone, rtrim($message) . "\nMinutes: " . route('pta.invite', $r->token), null,
        ], null);
    }

    /** The default follow-up text for members who missed a meeting. */
    public function absenteeDraft(PtaMeeting $meeting): string
    {
        $passed = $meeting->resolutions()->where('result', 'passed')->pluck('description');

        return "We missed you at the PTA meeting \"{$meeting->title}\" on " . $meeting->meeting_date->format('d M') . '.'
            . ($passed->isNotEmpty()
                ? ' Decisions: ' . $passed->take(3)->map(fn ($d) => Str::limit($d, 60))->implode('; ') . '.'
                : '')
            . ' Please read the minutes.';
    }

    /**
     * Queue a dues reminder SMS to members with an unpaid or part-paid due
     * this term who have not been reminded yet. Returns how many were queued.
     */
    public function sendDuesReminder(int $schoolId, ?int $termId = null, ?School $school = null): int
    {
        $termId = $termId ?? Term::where('is_active', true)->value('id');
        $currency = $school?->currency() ?? 'GHS';
        // how to pay: online through the parent portal (phone sign-in) when it is switched on
        $online = $school && app(PtaDuesPaymentService::class)->onlineEnabled($school);
        $portal = preg_replace('#^https?://#', '', route('parent.login'));

        $query = DB::table('pta_dues')
            ->join('pta_members', 'pta_members.id', '=', 'pta_dues.member_id')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->where('pta_dues.school_id', $schoolId)
            ->where('pta_dues.term_id', $termId)
            ->whereIn('pta_dues.status', ['unpaid', 'partial'])
            ->where('pta_dues.reminder_sent', false)
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            ->select(['pta_dues.id', 'pta_dues.amount', 'pta_dues.paid_amount', 'pta_dues.label', 'users.phone', 'users.name']);

        return $this->queueSms($schoolId, $query, function ($r) use ($currency, $online, $portal) {
            $paid = (float) $r->paid_amount;
            $msg = "PTA DUES REMINDER\n"
                . "Dear " . ($r->name ?: 'Parent') . ",\n"
                . "Your " . ($r->label ? "PTA {$r->label}" : 'PTA dues') . " balance is {$currency} " . number_format((float) $r->amount - $paid, 2) . ".\n"
                . ($paid > 0 ? "Paid so far: {$currency} " . number_format($paid, 2) . ".\n" : '')
                . ($online
                    ? "Pay online (MoMo/card): {$portal} - sign in with this phone number. Or pay at the school office. Thank you."
                    : "Please pay at the school office at your earliest convenience. Thank you.");
            return [$r->phone, $msg, $r->id];
        }, null, 'pta_dues', 'pta_dues.id');
    }

    /**
     * Queue the meeting's decided resolutions to every active member.
     * Returns how many messages were queued (0 when nothing is decided yet).
     */
    public function sendResolutionNotification(PtaMeeting $meeting, ?School $school = null): int
    {
        $resolutions = $meeting->resolutions()->where('result', '!=', 'pending')->get();
        if ($resolutions->isEmpty()) return 0;

        $resList = $resolutions->values()->map(fn($r, $i) => ($i + 1) . ". " . Str::limit($r->description, 60) . " — " . strtoupper($r->result))->implode("\n");

        $msg = "PTA MEETING RESOLUTIONS\n"
            . $meeting->title . " (" . $meeting->meeting_date->format('d M Y') . ")\n\n"
            . $resList;

        $query = DB::table('pta_members')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->where('pta_members.school_id', $meeting->school_id)
            ->where('pta_members.status', 'active')
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            // a meeting for chosen groups shares its outcome with the parents it invited
            ->when(! $meeting->invitesEveryone(), fn ($q) => $q->whereExists(fn ($e) => $e->from('pta_meeting_attendance as a')
                ->whereColumn('a.member_id', 'pta_members.id')->where('a.meeting_id', $meeting->id)))
            ->select(['pta_members.id', 'users.phone']);

        return $this->queueSms($meeting->school_id, $query, fn ($r) => [$r->phone, null, null], $msg);
    }

    /**
     * Walk the query in chunks and dispatch one SMS job per chunk.
     */
    private function queueSms(int $schoolId, $query, callable $item, ?string $message, ?string $markTable = null, string $idColumn = 'pta_members.id'): int
    {
        $queued = 0;
        $query->chunkById(self::SMS_BATCH, function ($rows) use (&$queued, $schoolId, $item, $message, $markTable) {
            $items = $rows->map($item)->values()->all();
            if ($items) {
                \App\Jobs\SendPtaSmsBatchJob::dispatch($schoolId, $items, $message, $markTable);
                $queued += count($items);
            }
        }, $idColumn, 'id');
        return $queued;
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
     *
     * Only the first (primary) guardian of each student gets an account and a
     * membership: one account per family, so members never outnumber students
     * and each child is billed once (see bulkGenerateDues).
     *
     * Built for thousands of guardians: users and memberships are looked up per batch
     * (not per guardian), and a single password hash is reused for every account made
     * in this run (it hashes a random secret nobody knows, so each account is equally
     * unusable until the parent resets it). Pass $deadline (microtime) to stop early;
     * 'remaining' says how many guardians still need an account.
     */
    public function autoEnrollParents(int $schoolId, ?float $deadline = null): array
    {
        $enrolled = 0; $created = 0; $failed = 0;
        $now = now();

        $memberSet = array_flip(PtaMember::where('school_id', $schoolId)->pluck('user_id')->all());
        $alreadyMembers = count($memberSet);
        $member = function (int $userId, ?string $occupation = null) use ($schoolId, $now, &$memberSet): array {
            $memberSet[$userId] = true;
            return ['school_id' => $schoolId, 'user_id' => $userId, 'role' => 'member', 'status' => 'active',
                    'occupation' => $occupation ? Str::limit($occupation, 100, '') : null,
                    'joined_at' => $now->toDateString(), 'created_at' => $now, 'updated_at' => $now];
        };

        $activeGuardians = fn () => DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('students.is_active', true)
            ->where('students.school_id', $schoolId)
            ->where('guardians.priority', 'primary');

        // 1. Guardians who already have accounts → bulk insert memberships
        $rows = [];
        foreach ($activeGuardians()->whereNotNull('guardians.user_id')->distinct()->pluck('guardians.user_id') as $uid) {
            if (!isset($memberSet[$uid])) $rows[] = $member((int) $uid);
        }
        foreach (array_chunk($rows, 500) as $chunk) $enrolled += DB::table('pta_members')->insertOrIgnore($chunk);

        // 2. Guardians without accounts but with a phone or email
        $pending = fn () => $activeGuardians()->whereNull('guardians.user_id')
            ->where(fn ($q) => $q->where('guardians.phone_number', '!=', '')
                ->orWhere(fn ($q) => $q->whereNotNull('guardians.email')->where('guardians.email', '!=', '')));

        $hash   = null;
        $lastId = 0;
        $out    = false;
        while (!$out) {
            $batch = $pending()->where('guardians.id', '>', $lastId)->orderBy('guardians.id')->limit(300)
                ->get(['guardians.id as guardian_id', 'guardians.name', 'guardians.phone_number', 'guardians.email', 'guardians.occupation']);
            if ($batch->isEmpty()) break;
            $lastId = $batch->last()->guardian_id;

            $phones = $batch->map(fn ($g) => trim((string) $g->phone_number))->filter()->unique()->values()->all();
            $emails = $batch->map(fn ($g) => strtolower(trim((string) $g->email)))->filter()->unique()->values()->all();
            $byPhone = []; $byEmail = []; $trashed = [];
            // Includes removed accounts (e.g. a second guardian's, removed when the
            // one-account-per-family rule came in): if that guardian is now the first
            // guardian, their old account is restored rather than clashing with it.
            User::withTrashed()
                ->where(fn ($q) => $q->whereIn('phone', $phones ?: ['']) ->orWhereIn('username', $phones ?: [''])->orWhereIn('email', $emails ?: ['']))
                ->get(['id', 'phone', 'username', 'email', 'deleted_at'])
                ->each(function ($u) use (&$byPhone, &$byEmail, &$trashed) {
                    if ($u->deleted_at) $trashed[$u->id] = true;
                    if ($u->phone) $byPhone[$u->phone] ??= $u->id;
                    if ($u->username) $byPhone[$u->username] ??= $u->id;
                    if ($u->email) $byEmail[strtolower($u->email)] ??= $u->id;
                });

            foreach ($batch as $g) {
                if ($deadline && microtime(true) > $deadline) { $out = true; break; }
                $phone = trim((string) $g->phone_number) ?: null;
                $email = trim((string) $g->email) ?: null;
                $userId = ($phone ? ($byPhone[$phone] ?? null) : null) ?? ($email ? ($byEmail[strtolower($email)] ?? null) : null);

                try {
                    DB::transaction(function () use ($g, $phone, $email, $schoolId, $member, &$userId, &$hash, &$created, &$enrolled, &$memberSet, &$trashed) {
                        if ($userId && isset($trashed[$userId])) {
                            User::withTrashed()->whereKey($userId)->restore();
                            User::whereKey($userId)->update(['is_active' => true]);
                            unset($trashed[$userId]);
                        }
                        if (!$userId) {
                            // users.email is required and unique: guardians without one get a reserved,
                            // non-deliverable placeholder (RFC 2606 ".invalid") until a real email is added.
                            $hash ??= \Illuminate\Support\Facades\Hash::make(Str::password(32));
                            $userId = User::create([
                                'school_id' => $schoolId,
                                'name'      => $g->name ?: 'Parent',
                                'email'     => $email ?: 'guardian-' . $g->guardian_id . '-' . Str::lower(Str::random(6)) . '@no-email.invalid',
                                'phone'     => $phone,
                                'username'  => $phone ?: Str::slug($g->name ?: 'parent', '') . $g->guardian_id,
                                'password'  => $hash,
                                'role'      => 'parent',
                                'is_active' => true,
                                'force_password_change' => true,
                            ])->id;
                            $created++;
                        }
                        DB::table('guardians')->where('id', $g->guardian_id)->update(['user_id' => $userId]);
                        if (!isset($memberSet[$userId])) {
                            $enrolled += DB::table('pta_members')->insertOrIgnore([$member($userId, $g->occupation)]);
                        }
                    });
                    if ($phone) $byPhone[$phone] = $userId;
                    if ($email) $byEmail[strtolower($email)] = $userId;
                } catch (\Throwable $e) {
                    // One bad guardian row must not abort the whole enrolment run.
                    $failed++;
                    \Illuminate\Support\Facades\Log::warning("PTA auto-enroll skipped guardian {$g->guardian_id}: " . $e->getMessage());
                }
            }
        }

        $noContact = $activeGuardians()->whereNull('guardians.user_id')
            ->where(fn ($q) => $q->whereNull('guardians.phone_number')->orWhere('guardians.phone_number', ''))
            ->where(fn ($q) => $q->whereNull('guardians.email')->orWhere('guardians.email', ''))
            ->count();

        return [
            'enrolled'         => $enrolled,
            'already_members'  => $alreadyMembers,
            'accounts_created' => $created,
            'skipped'          => $failed + $noContact,
            'failed'           => $failed,
            'remaining'        => $pending()->count(),
        ];
    }

    /**
     * Deactivate PTA members whose children have all graduated/left.
     */
    public function deactivateGraduated(int $schoolId): int
    {
        // One UPDATE: ordinary members with no active child left at this school
        return PtaMember::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNotIn('role', ['chairman', 'vice_chairman', 'secretary', 'treasurer', 'financial_secretary', 'organizer'])
            ->whereNotExists(function ($q) use ($schoolId) {
                $q->select(DB::raw(1))
                    ->from('guardians')
                    ->join('students', 'students.id', '=', 'guardians.student_id')
                    ->whereColumn('guardians.user_id', 'pta_members.user_id')
                    ->where('guardians.priority', 'primary')
                    ->where('students.is_active', true)
                    ->where('students.school_id', $schoolId);
            })
            ->update(['status' => 'inactive']);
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
