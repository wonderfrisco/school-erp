<?php

namespace App\Services;

use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\PtaMember;
use App\Models\Term;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PTA meeting attendance: finding a parent fast (by their name, phone, a
 * child's name or index number, or their invitation code), checking them in,
 * bulk marking with undo, live turnout, the turnout forecast and each
 * parent's attendance history.
 *
 * Parents are linked to children through guardians.user_id = pta_members.user_id.
 */
class PtaAttendanceService
{
    public const TABS = [
        'all' => 'Everyone',
        'todo' => 'To check in',
        'present' => 'Present',
        'yes_absent' => 'Said yes, not here',
        'cant' => 'Can’t come',
    ];

    /** Used for the forecast until the school has held meetings of its own. */
    private const DEFAULT_TURNOUT = ['yes' => 0.8, 'maybe' => 0.4, 'no' => 0.05, 'pending' => 0.15];

    public function __construct(private PtaAudienceService $audience) {}

    /**
     * Put the members the meeting invites on its list: everyone when it was
     * scheduled, then anyone who joins the PTA or starts matching its groups
     * (a new Form 1 day student, say) until it is held. Returns the ids of
     * the rows added.
     *
     * @return list<int>
     */
    public function syncRoster(PtaMeeting $meeting): array
    {
        if (in_array($meeting->status, ['completed', 'cancelled'], true)) {
            return [];
        }
        $missing = $this->notOnList($meeting, $meeting->audience)->pluck('pta_members.id');
        $now = now();
        foreach ($missing->chunk(500) as $chunk) {
            PtaMeetingAttendance::insert($chunk->map(fn ($id) => [
                'meeting_id' => $meeting->id, 'member_id' => $id, 'token' => PtaMeetingAttendance::newToken(),
                'created_at' => $now, 'updated_at' => $now,
            ])->values()->all());
        }
        PtaMeetingAttendance::ensureTokens($meeting->id);

        return $missing->isEmpty() ? [] : PtaMeetingAttendance::where('meeting_id', $meeting->id)
            ->whereIn('member_id', $missing)->pluck('id')->all();
    }

    /**
     * What changing a meeting's groups would do: who joins the list and who
     * leaves it. Parents already checked in, walk-ins and parents added by
     * hand always stay.
     *
     * @return array{add: int, remove: int, keep_replied: int}
     */
    public function audienceDiff(PtaMeeting $meeting, ?array $audience): array
    {
        $leaving = $this->leaving($meeting, $audience);

        return [
            'add' => $this->notOnList($meeting, $audience)->count(),
            'remove' => (clone $leaving)->count(),
            'keep_replied' => (clone $leaving)->where('rsvp_status', '!=', 'pending')->count(),
        ];
    }

    /**
     * Change who a meeting invites and update its list to match.
     *
     * @return array{added: list<int>, removed: int}
     */
    public function changeAudience(PtaMeeting $meeting, ?array $audience): array
    {
        return DB::transaction(function () use ($meeting, $audience) {
            $meeting->update(['audience' => $audience]);
            $removed = $this->leaving($meeting, $audience)->delete();

            return ['added' => $this->syncRoster($meeting), 'removed' => $removed];
        });
    }

    /** Members an audience covers who aren't on the meeting's list yet. */
    private function notOnList(PtaMeeting $meeting, ?array $audience): Builder
    {
        return $this->audience->members($meeting->school_id, $audience)
            ->whereNotExists(fn ($q) => $q->from('pta_meeting_attendance')->whereColumn('member_id', 'pta_members.id')->where('meeting_id', $meeting->id));
    }

    /** Rows an audience no longer covers and that may go: never check-ins, walk-ins or parents added by hand. */
    private function leaving(PtaMeeting $meeting, ?array $audience): Builder
    {
        return PtaMeetingAttendance::where('meeting_id', $meeting->id)
            ->whereNull('source')->where('attended', false)
            ->whereNotIn('member_id', $this->audience->members($meeting->school_id, $audience)->select('pta_members.id'));
    }

    /**
     * Active PTA members who are not on this meeting's list, for adding a
     * parent who turns up uninvited.
     *
     * @return list<array{id: int, name: string, phone: ?string, children: list<array>}>
     */
    public function outsiders(PtaMeeting $meeting, string $q, int $limit = 8): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $digits = preg_replace('/\D/', '', $q);
        $members = PtaMember::query()->where('pta_members.status', 'active')
            ->leftJoin('users', 'users.id', '=', 'pta_members.user_id')
            ->whereNotExists(fn ($s) => $s->from('pta_meeting_attendance as a')->whereColumn('a.member_id', 'pta_members.id')->where('a.meeting_id', $meeting->id))
            ->where(function ($w) use ($q, $digits) {
                $w->where('users.name', 'like', "%{$q}%")
                    ->orWhereExists(fn ($s) => $s->from('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
                        ->whereColumn('g.user_id', 'pta_members.user_id')->where('s.is_active', true)
                        ->where(fn ($x) => $x->where('s.full_name', 'like', "%{$q}%")->orWhere('s.index_number', $q)));
                if (strlen($digits) >= 4) {
                    $w->orWhereRaw("REPLACE(REPLACE(REPLACE(users.phone, ' ', ''), '-', ''), '.', '') like ?", ['%'.substr($digits, -min(9, strlen($digits))).'%']);
                }
            })
            ->orderBy('users.name')->limit($limit)
            ->get(['pta_members.id', 'pta_members.user_id', 'users.name', 'users.phone']);
        $children = $this->children($members->pluck('user_id')->filter()->unique()->values());

        return $members->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name ?: 'Unnamed member',
            'phone' => ($p = PhoneNumber::firstGhana($m->phone)) ? PhoneNumber::local($p) : $m->phone,
            'children' => $children[$m->user_id] ?? [],
        ])->values()->all();
    }

    /** Put a member who wasn't invited on the list and check them in. */
    public function walkIn(PtaMeeting $meeting, PtaMember $member, ?int $by = null): PtaMeetingAttendance
    {
        $a = PtaMeetingAttendance::firstOrCreate(
            ['meeting_id' => $meeting->id, 'member_id' => $member->id],
            ['source' => 'walk_in', 'token' => PtaMeetingAttendance::newToken()]
        );
        $this->checkIn($a, 'staff', $by);

        return $a;
    }

    /**
     * How many members quorum is worked out from, and what they are.
     *
     * @return array{count: int, label: string}
     */
    public function quorumBase(PtaMeeting $meeting): array
    {
        if ($meeting->quorumCountsAllMembers()) {
            return ['count' => PtaMember::withoutGlobalScopes()->where('school_id', $meeting->school_id)->where('status', 'active')->count(), 'label' => 'PTA members'];
        }

        // walk-ins came without an invitation, so they don't raise the bar
        return ['count' => PtaMeetingAttendance::where('meeting_id', $meeting->id)->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'walk_in'))->count(), 'label' => 'invited'];
    }

    /** Whether the present count reaches quorum (used when a meeting is completed). */
    public function quorumMet(PtaMeeting $meeting): bool
    {
        $base = $this->quorumBase($meeting)['count'];
        $present = $meeting->attendances()->where('attended', true)->count();

        return $base > 0 && $present >= (int) ceil($base * $meeting->quorum_percentage / 100);
    }

    /**
     * One page of the attendance list.
     *
     * @param  array{q?: ?string, tab?: ?string, class_id?: ?int, level?: ?int, house_id?: ?int, owing?: bool, first_time?: bool, rsvp?: ?string}  $f
     * @return array{rows: list<array>, total: int, has_more: bool}
     */
    public function rows(PtaMeeting $meeting, array $f, int $page = 1, int $perPage = 40): array
    {
        $query = $this->filtered($meeting, $f);
        $total = (clone $query)->count();

        $q = trim((string) ($f['q'] ?? ''));
        $items = $query->select('pta_meeting_attendance.*')
            ->with(['member:id,user_id,role,school_id', 'member.user:id,name,phone'])
            // A typed invitation code or an exact name match goes first.
            ->when($q !== '', fn ($w) => $w->orderByRaw('CASE WHEN pta_meeting_attendance.token = ? THEN 0 ELSE 1 END', [strtoupper($q)]))
            ->orderByRaw('CASE WHEN pta_meeting_attendance.attended = 1 THEN 1 ELSE 0 END')
            ->orderBy('users.name')
            ->forPage($page, $perPage)
            ->get();

        return ['rows' => $this->present($meeting, $items), 'total' => $total, 'has_more' => $page * $perPage < $total];
    }

    /** The rows a filter matches, as a query (used by the list and by bulk marking). */
    public function filtered(PtaMeeting $meeting, array $f): Builder
    {
        $q = trim((string) ($f['q'] ?? ''));
        $digits = preg_replace('/\D/', '', $q);
        $active = fn ($s) => $s->from('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
            ->whereColumn('g.user_id', 'pta_members.user_id')->where('s.is_active', true);

        return PtaMeetingAttendance::query()
            ->where('pta_meeting_attendance.meeting_id', $meeting->id)
            ->join('pta_members', 'pta_members.id', '=', 'pta_meeting_attendance.member_id')
            ->leftJoin('users', 'users.id', '=', 'pta_members.user_id')
            ->when($q !== '', fn ($w) => $w->where(function ($w) use ($q, $digits, $active) {
                $w->where('users.name', 'like', "%{$q}%")
                    ->orWhere('pta_meeting_attendance.token', strtoupper($q))
                    ->orWhereExists(fn ($s) => $active($s)->where(fn ($x) => $x->where('s.full_name', 'like', "%{$q}%")->orWhere('s.index_number', $q)));
                if (strlen($digits) >= 4) {
                    // the last digits of a phone, however it was typed on record
                    $tail = '%'.substr($digits, -min(9, strlen($digits))).'%';
                    $w->orWhereRaw("REPLACE(REPLACE(REPLACE(users.phone, ' ', ''), '-', ''), '.', '') like ?", [$tail])
                        ->orWhereExists(fn ($s) => $s->from('guardians as g2')->whereColumn('g2.user_id', 'pta_members.user_id')
                            ->whereRaw("REPLACE(REPLACE(g2.phone_number, ' ', ''), '-', '') like ?", [$tail]));
                }
            }))
            ->when(($f['tab'] ?? 'all') === 'todo', fn ($w) => $w->where('pta_meeting_attendance.attended', false)->where('pta_meeting_attendance.rsvp_status', '!=', 'no'))
            ->when(($f['tab'] ?? '') === 'present', fn ($w) => $w->where('pta_meeting_attendance.attended', true))
            ->when(($f['tab'] ?? '') === 'yes_absent', fn ($w) => $w->where('pta_meeting_attendance.attended', false)->where('pta_meeting_attendance.rsvp_status', 'yes'))
            ->when(($f['tab'] ?? '') === 'cant', fn ($w) => $w->where('pta_meeting_attendance.rsvp_status', 'no'))
            ->when(in_array($f['rsvp'] ?? null, ['yes', 'no', 'maybe', 'pending'], true), fn ($w) => $w->where('pta_meeting_attendance.rsvp_status', $f['rsvp']))
            ->when(! empty($f['class_id']), fn ($w) => $w->whereExists(fn ($s) => $active($s)->where('s.class_id', (int) $f['class_id'])))
            ->when(! empty($f['house_id']), fn ($w) => $w->whereExists(fn ($s) => $active($s)->where('s.house_id', (int) $f['house_id'])))
            ->when(! empty($f['level']), fn ($w) => $w->whereExists(fn ($s) => $active($s)->join('classes as c', 'c.id', '=', 's.class_id')->where('c.level_number', (int) $f['level'])))
            ->when(! empty($f['owing']), fn ($w) => $w->whereExists(fn ($s) => $s->from('pta_dues as d')->whereColumn('d.member_id', 'pta_members.id')
                ->whereIn('d.status', ['unpaid', 'partial'])
                ->when(Term::where('is_active', true)->value('id'), fn ($x, $term) => $x->where('d.term_id', $term))))
            ->when(! empty($f['first_time']), fn ($w) => $w->whereNotExists(fn ($s) => $s->from('pta_meeting_attendance as a2')
                ->whereColumn('a2.member_id', 'pta_members.id')->where('a2.meeting_id', '!=', $meeting->id)->where('a2.attended', true)));
    }

    /**
     * Rows as the list and the check-in screen show them: the parent, their
     * children, RSVP, check-in time and how they've attended before.
     *
     * @param  Collection<int, PtaMeetingAttendance>  $items
     */
    public function present(PtaMeeting $meeting, Collection $items): array
    {
        $userIds = $items->pluck('member.user_id')->filter()->unique()->values();
        $children = $this->children($userIds);
        $history = $this->history($meeting, $items->pluck('member_id')->all());
        $start = $meeting->lateAt();

        return $items->map(function (PtaMeetingAttendance $a) use ($children, $history, $start) {
            $user = $a->member?->user;
            $phone = PhoneNumber::firstGhana($user?->phone);
            $kids = $children[$a->member?->user_id] ?? [];
            $name = trim((string) $user?->name);

            return [
                'id' => $a->id,
                'member_id' => $a->member_id,
                // a "name" that is really a phone number reads better as the children's parent
                'name' => $name === '' || preg_match('/^[\d\s+\/-]{7,}$/', $name)
                    ? ($kids ? 'Parent of '.collect($kids)->pluck('name')->map(fn ($n) => ucwords(strtolower($n)))->implode(' & ') : 'Unnamed member')
                    : $name,
                'phone' => $phone ? PhoneNumber::local($phone) : ($user?->phone ?: null),
                'role' => $a->member?->role !== 'member' ? (PtaMember::ROLES[$a->member?->role] ?? null) : null,
                'children' => $kids,
                'rsvp' => $a->rsvp_status,
                'attended' => (bool) $a->attended,
                'time' => $a->checked_in_at?->format('H:i'),
                'late' => $a->checked_in_at && $a->checked_in_at->gt($start),
                'by' => $a->checked_in_name,
                'excused' => $a->excused_reason,
                'method' => $a->check_in_method,
                'code' => $a->token,
                'walk_in' => $a->source === 'walk_in',
                'history' => $history[$a->member_id] ?? null,
            ];
        })->values()->all();
    }

    /** @return array<int, list<array{name: string, class: ?string, house: ?string}>> user_id => children */
    public function children(Collection $userIds): array
    {
        if ($userIds->isEmpty()) {
            return [];
        }

        return DB::table('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
            ->leftJoin('classes as c', 'c.id', '=', 's.class_id')->leftJoin('houses as h', 'h.id', '=', 's.house_id')
            ->whereIn('g.user_id', $userIds)->where('s.is_active', true)->whereNull('s.deleted_at')
            ->orderBy('s.full_name')
            ->get(['g.user_id', 's.id', 's.full_name', 'c.name as class', 'h.name as house'])
            ->unique(fn ($r) => $r->user_id.'-'.$r->id)
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->map(fn ($r) => ['name' => $r->full_name, 'class' => $r->class, 'house' => $r->house])->values()->all())
            ->all();
    }

    /**
     * How often each member came to the last five completed meetings before
     * this one.
     *
     * @return array<int, array{came: int, of: int}>
     */
    public function history(PtaMeeting $meeting, array $memberIds): array
    {
        $past = PtaMeeting::where('school_id', $meeting->school_id)->where('status', 'completed')
            ->where('id', '!=', $meeting->id)->where('meeting_date', '<=', $meeting->meeting_date)
            ->orderByDesc('meeting_date')->limit(5)->pluck('id');
        if ($past->isEmpty() || ! $memberIds) {
            return [];
        }

        return DB::table('pta_meeting_attendance')->whereIn('meeting_id', $past)->whereIn('member_id', $memberIds)
            ->groupBy('member_id')->selectRaw('member_id, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as came, COUNT(*) as of')
            ->get()->mapWithKeys(fn ($r) => [$r->member_id => ['came' => (int) $r->came, 'of' => (int) $r->of]])->all();
    }

    /** Check one parent in. The first check-in time is kept. */
    /** $name: who came for the family when it isn't the member (e.g. the mother). */
    public function checkIn(PtaMeetingAttendance $a, string $method, ?int $by = null, ?string $name = null): bool
    {
        if ($a->attended) {
            return false;
        }
        $a->update(['attended' => true, 'checked_in_at' => now(), 'check_in_method' => $method, 'checked_in_by' => $by, 'checked_in_name' => $name]);

        return true;
    }

    public function undo(PtaMeetingAttendance $a): void
    {
        $a->update(['attended' => false, 'checked_in_at' => null, 'check_in_method' => null, 'checked_in_by' => null, 'checked_in_name' => null]);
    }

    /**
     * Mark everyone a filter matches present or absent.
     *
     * @return list<int> the attendance ids that changed (for undo)
     */
    public function bulk(PtaMeeting $meeting, array $filters, bool $present, ?int $by = null): array
    {
        $ids = $this->filtered($meeting, $filters)->where('pta_meeting_attendance.attended', ! $present)
            ->pluck('pta_meeting_attendance.id')->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            PtaMeetingAttendance::whereIn('id', $chunk)->update($present
                ? ['attended' => true, 'checked_in_at' => now(), 'check_in_method' => 'bulk', 'checked_in_by' => $by]
                : ['attended' => false, 'checked_in_at' => null, 'check_in_method' => null, 'checked_in_by' => null]);
        }

        return $ids;
    }

    /** Put back rows a bulk action changed. */
    public function revert(PtaMeeting $meeting, array $ids, bool $wasPresent): int
    {
        $n = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $n += PtaMeetingAttendance::where('meeting_id', $meeting->id)->whereIn('id', $chunk)->update($wasPresent
                ? ['attended' => true, 'checked_in_at' => now(), 'check_in_method' => 'bulk']
                : ['attended' => false, 'checked_in_at' => null, 'check_in_method' => null, 'checked_in_by' => null]);
        }

        return $n;
    }

    /** Live numbers for the page, the check-in screen and the projector. */
    public function stats(PtaMeeting $meeting, bool $full = true): array
    {
        $rows = DB::table('pta_meeting_attendance')->where('meeting_id', $meeting->id)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN rsvp_status = 'yes' THEN 1 ELSE 0 END) as yes, SUM(CASE WHEN rsvp_status = 'no' THEN 1 ELSE 0 END) as no,
                SUM(CASE WHEN rsvp_status = 'maybe' THEN 1 ELSE 0 END) as maybe")
            ->first();
        $qb = $this->quorumBase($meeting);
        $active = $qb['count'];
        $needed = (int) ceil($active * $meeting->quorum_percentage / 100);
        $present = (int) $rows->present;
        $late = $meeting->lateAt();

        $base = [
            'present' => $present,
            'total' => (int) $rows->total,
            'active' => $active,
            'quorum_of' => $qb['label'],
            'walk_ins' => $meeting->attendances()->where('source', 'walk_in')->count(),
            'quorum_needed' => $needed,
            'quorum_pct' => $meeting->quorum_percentage,
            'quorum_met' => $needed > 0 && $present >= $needed,
            'rsvp' => ['yes' => (int) $rows->yes, 'maybe' => (int) $rows->maybe, 'no' => (int) $rows->no,
                'pending' => max(0, (int) $rows->total - (int) $rows->yes - (int) $rows->maybe - (int) $rows->no)],
            'yes_here' => $meeting->attendances()->where('rsvp_status', 'yes')->where('attended', true)->count(),
            'late' => $meeting->attendances()->where('checked_in_at', '>', $late)->count(),
            'updated' => now()->format('H:i:s'),
        ];

        return $full ? $base + [
            'forecast' => $this->forecast($meeting),
            'by_level' => $this->breakdown($meeting, 'c.level_number', 'level'),
            'by_class' => $this->breakdown($meeting, 'c.name', 'class'),
            'by_house' => $this->breakdown($meeting, 'h.name', 'house'),
            'arrivals' => $this->arrivals($meeting),
        ] : $base;
    }

    /** Present / invited for each form, class or house (a parent counts in each child's group). */
    private function breakdown(PtaMeeting $meeting, string $column, string $as): array
    {
        return DB::table('pta_meeting_attendance as a')->join('pta_members as m', 'm.id', '=', 'a.member_id')
            ->join('guardians as g', 'g.user_id', '=', 'm.user_id')->join('students as s', 's.id', '=', 'g.student_id')
            ->leftJoin('classes as c', 'c.id', '=', 's.class_id')->leftJoin('houses as h', 'h.id', '=', 's.house_id')
            ->where('a.meeting_id', $meeting->id)->where('s.is_active', true)->whereNull('s.deleted_at')->whereNotNull($column)
            ->groupBy($column)
            ->selectRaw("$column as label, COUNT(DISTINCT a.id) as invited, COUNT(DISTINCT CASE WHEN a.attended = 1 THEN a.id END) as present")
            ->get()
            ->map(fn ($r) => [
                'label' => $as === 'level' ? 'Form '.$r->label : (string) $r->label,
                'invited' => (int) $r->invited, 'present' => (int) $r->present,
                'pct' => $r->invited ? (int) round($r->present / $r->invited * 100) : 0,
            ])
            ->sortBy($as === 'level' ? 'label' : fn ($r) => -$r['pct'])->values()->all();
    }

    /** Check-ins per 10 minutes, from the first arrival. */
    private function arrivals(PtaMeeting $meeting): array
    {
        $times = $meeting->attendances()->whereNotNull('checked_in_at')->where('check_in_method', '!=', 'bulk')
            ->orderBy('checked_in_at')->pluck('checked_in_at');
        if ($times->isEmpty()) {
            return [];
        }
        $buckets = [];
        foreach ($times as $t) {
            $t = \Illuminate\Support\Carbon::parse($t);
            $key = $t->copy()->setMinute(intdiv($t->minute, 10) * 10)->format('H:i');
            $buckets[$key] = ($buckets[$key] ?? 0) + 1;
        }

        return collect($buckets)->map(fn ($n, $at) => ['at' => $at, 'n' => $n])->values()->all();
    }

    /**
     * Expected turnout from the replies so far, using how people with each
     * reply actually turned up at this school's past meetings.
     *
     * @return array{expected: int, rates: array<string, float>, based_on: int}
     */
    public function forecast(PtaMeeting $meeting): array
    {
        $past = PtaMeeting::where('school_id', $meeting->school_id)->where('status', 'completed')->where('id', '!=', $meeting->id)
            ->orderByDesc('meeting_date')->limit(6)->pluck('id');
        $rates = self::DEFAULT_TURNOUT;
        if ($past->isNotEmpty()) {
            $seen = DB::table('pta_meeting_attendance')->whereIn('meeting_id', $past)->groupBy('rsvp_status')
                ->selectRaw('rsvp_status, COUNT(*) as n, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as came')->get();
            foreach ($seen as $r) {
                if ($r->n >= 10 && isset($rates[$r->rsvp_status])) {
                    $rates[$r->rsvp_status] = round($r->came / $r->n, 2);
                }
            }
        }
        $counts = DB::table('pta_meeting_attendance')->where('meeting_id', $meeting->id)->groupBy('rsvp_status')
            ->selectRaw('rsvp_status, COUNT(*) as n')->pluck('n', 'rsvp_status');
        $expected = 0;
        foreach ($rates as $status => $rate) {
            $expected += ($counts[$status] ?? 0) * $rate;
        }

        return ['expected' => (int) round($expected), 'rates' => $rates, 'based_on' => $past->count()];
    }

    /**
     * Turnout across recent meetings and the groups that come least, for the
     * Insights tab.
     */
    public function insights(PtaMeeting $meeting): array
    {
        $trend = PtaMeeting::where('school_id', $meeting->school_id)->where('status', 'completed')
            ->withCount(['attendances', 'attendances as present_count' => fn ($q) => $q->where('attended', true)])
            ->orderByDesc('meeting_date')->limit(8)->get()->reverse()
            ->map(fn ($m) => ['id' => $m->id, 'title' => $m->title, 'date' => $m->meeting_date->format('j M Y'),
                'pct' => $m->attendances_count ? (int) round($m->present_count / $m->attendances_count * 100) : 0,
                'present' => $m->present_count, 'invited' => $m->attendances_count])
            ->values()->all();

        $held = PtaMeeting::where('school_id', $meeting->school_id)->where('status', 'completed')->pluck('id');
        $never = $held->isEmpty() ? 0 : PtaMember::where('school_id', $meeting->school_id)->where('status', 'active')
            ->whereNotExists(fn ($q) => $q->from('pta_meeting_attendance')->whereColumn('member_id', 'pta_members.id')
                ->whereIn('meeting_id', $held)->where('attended', true))->count();

        $classes = collect($this->stats($meeting)['by_class'])->filter(fn ($r) => $r['invited'] >= 5);

        return [
            'trend' => $trend,
            'never' => $never,
            'held' => $held->count(),
            'lowest' => $classes->sortBy('pct')->take(5)->values()->all(),
            'highest' => $classes->sortByDesc('pct')->take(5)->values()->all(),
        ];
    }
}
