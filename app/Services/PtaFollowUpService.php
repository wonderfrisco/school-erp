<?php

namespace App\Services;

use App\Models\PtaDue;
use App\Models\PtaMeeting;
use App\Models\Term;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Parents who need following up: those who keep owing (dues unpaid across
 * terms, or nothing paid for a long time) and those who keep missing
 * meetings they were invited to. Feeds the Follow-up page, its CSV and the
 * printed letters. Nothing here sends a text.
 */
class PtaFollowUpService
{
    public const LISTS = ['owing' => 'Keep owing', 'absent' => 'Keep missing meetings'];

    /** Clean filters with defaults: owe from 2+ terms; missed 2 of the last 3 meetings. */
    public function filters(array $in): array
    {
        $int = fn ($k, $d, $min, $max) => max($min, min($max, (int) ($in[$k] ?? $d) ?: $d));

        return [
            'list' => array_key_exists($in['list'] ?? '', self::LISTS) ? $in['list'] : 'owing',
            'terms' => $int('terms', 2, 1, 6),
            'min_owed' => max(0, (float) ($in['min_owed'] ?? 0)),
            'quiet_days' => in_array((int) ($in['quiet_days'] ?? 0), [30, 60, 90, 180], true) ? (int) $in['quiet_days'] : 0,
            'last' => $int('last', 3, 2, 10),
            'missed' => $int('missed', 2, 1, 10),
            'q' => trim((string) ($in['q'] ?? '')),
        ];
    }

    /**
     * Members with money owing from at least $f['terms'] terms (bills with no
     * term count as one), owing at least min_owed, and, when quiet_days is set,
     * with no payment in that many days. Biggest balance first.
     */
    public function owing(int $schoolId, array $f): Builder
    {
        $owing = "d.status IN ('".implode("','", PtaDue::OWING)."')";

        return $this->base($schoolId, $f['q'])
            ->join('pta_dues as d', 'd.member_id', '=', 'm.id')
            ->groupBy('m.id', 'm.user_id', 'u.name', 'u.phone')
            ->selectRaw("m.id, m.user_id, u.name, u.phone,
                SUM(CASE WHEN $owing THEN d.amount - d.paid_amount ELSE 0 END) as owed,
                COUNT(DISTINCT CASE WHEN $owing THEN COALESCE(d.term_id, 0) END) as terms,
                MAX(d.payment_date) as last_paid")
            ->havingRaw("SUM(CASE WHEN $owing THEN d.amount - d.paid_amount ELSE 0 END) > 0")
            // a plain number, not a binding: SQLite compares a bound value as text against the sum
            ->havingRaw("SUM(CASE WHEN $owing THEN d.amount - d.paid_amount ELSE 0 END) >= ".number_format((float) $f['min_owed'], 2, '.', ''))
            ->havingRaw("COUNT(DISTINCT CASE WHEN $owing THEN COALESCE(d.term_id, 0) END) >= ?", [$f['terms']])
            ->when($f['quiet_days'], fn ($q) => $q->havingRaw('(MAX(d.payment_date) IS NULL OR MAX(d.payment_date) < ?)', [now()->subDays($f['quiet_days'])]))
            ->orderByDesc('owed');
    }

    /** The last $f['last'] completed meetings, newest first. */
    public function recentMeetings(int $schoolId, int $last): Collection
    {
        return PtaMeeting::withoutGlobalScopes()->where('school_id', $schoolId)->where('status', 'completed')
            ->orderByDesc('meeting_date')->limit($last)->get(['id', 'title', 'meeting_date']);
    }

    /**
     * Members invited to the recent meetings who missed at least $f['missed']
     * of them. Apologies accepted (excused) don't count as missed.
     */
    public function absent(int $schoolId, array $f): Builder
    {
        $ids = $this->recentMeetings($schoolId, $f['last'])->pluck('id')->all() ?: [0];
        $missed = 'SUM(CASE WHEN a.attended = 0 AND a.excused_at IS NULL THEN 1 ELSE 0 END)';

        return $this->base($schoolId, $f['q'])
            ->join('pta_meeting_attendance as a', 'a.member_id', '=', 'm.id')
            ->whereIn('a.meeting_id', $ids)
            ->groupBy('m.id', 'm.user_id', 'u.name', 'u.phone')
            ->selectRaw("m.id, m.user_id, u.name, u.phone, COUNT(*) as invited, $missed as missed")
            ->havingRaw("$missed >= ?", [$f['missed']])
            ->orderByDesc('missed')->orderBy('u.name');
    }

    public function query(int $schoolId, array $f): Builder
    {
        return $f['list'] === 'absent' ? $this->absent($schoolId, $f) : $this->owing($schoolId, $f);
    }

    /**
     * What the page and the letters show besides the totals, for the given rows:
     * children, and per list the owing bills or the meetings missed.
     *
     * @param  Collection<int, object>  $rows
     */
    public function details(int $schoolId, Collection $rows, array $f): Collection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }
        $kids = DB::table('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')->leftJoin('classes as c', 'c.id', '=', 's.class_id')
            ->whereIn('g.user_id', $rows->pluck('user_id'))->where('s.is_active', true)->whereNull('s.deleted_at')
            ->distinct()->get(['g.user_id', 's.full_name', 'c.name as class_name'])->groupBy('user_id');

        if ($f['list'] === 'absent') {
            $meetings = $this->recentMeetings($schoolId, $f['last'])->keyBy('id');
            $misses = DB::table('pta_meeting_attendance')->whereIn('member_id', $rows->pluck('id'))->whereIn('meeting_id', $meetings->keys())
                ->where('attended', false)->whereNull('excused_at')->get(['member_id', 'meeting_id'])->groupBy('member_id');
        } else {
            $bills = PtaDue::withoutGlobalScopes()->with('term:id,name', 'meeting:id,title,meeting_date')->whereIn('member_id', $rows->pluck('id'))
                ->owing()->orderBy('created_at')->get()->groupBy('member_id');
        }

        return $rows->map(function ($r) use ($kids, $f, &$meetings, &$misses, &$bills) {
            $r->children = ($kids[$r->user_id] ?? collect())->map(fn ($k) => $k->full_name.($k->class_name ? ' ('.$k->class_name.')' : ''))->values()->all();
            if ($f['list'] === 'absent') {
                $r->meetings = ($misses[$r->id] ?? collect())->map(fn ($x) => $meetings[$x->meeting_id] ?? null)->filter()->sortByDesc('meeting_date')->values()->all();
            } else {
                $r->bills = ($bills[$r->id] ?? collect())->values()->all();
            }

            return $r;
        });
    }

    /** The next meeting, for the attendance letter. */
    public function nextMeeting(int $schoolId): ?PtaMeeting
    {
        return PtaMeeting::withoutGlobalScopes()->where('school_id', $schoolId)->where('status', 'scheduled')
            ->whereDate('meeting_date', '>=', today())->orderBy('meeting_date')->first();
    }

    public function activeTermId(int $schoolId): int
    {
        return (int) Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->value('id');
    }

    private function base(int $schoolId, string $q): Builder
    {
        return DB::table('pta_members as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.school_id', $schoolId)->where('m.status', 'active')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('u.name', 'like', "%{$q}%")->orWhere('u.phone', 'like', "%{$q}%")));
    }
}
