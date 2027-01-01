<?php

namespace App\Services;

use App\Models\PtaDue;
use App\Models\PtaMeeting;
use App\Models\PtaMeetingAttendance;
use App\Models\School;
use App\Models\Term;
use Illuminate\Support\Str;

/**
 * Fines for PTA meetings, set under PTA → Settings: an amount for parents who
 * were invited and did not come, and one for parents who checked in after the
 * late time. Fines are charged once a meeting is completed and become PTA
 * dues, so parents see and pay them like any other bill.
 */
class PtaFineService
{
    public const KINDS = ['absent' => 'Absent', 'late' => 'Late'];

    /**
     * Who would be fined for a meeting and how much, leaving out anyone
     * already fined for it.
     *
     * enabled: fines are set for this kind of meeting; applies: they can be charged now.
     *
     * @return array{enabled: bool, applies: bool, reason: ?string, absent: list<int>, late: list<int>, excused: int,
     *     amounts: array{absent: float, late: float}, total: float, charged: array{count: int, total: float, paid: float}}
     */
    public function plan(PtaMeeting $meeting): array
    {
        $cfg = $this->school($meeting)->ptaFines();
        $existing = PtaDue::withoutGlobalScopes()->where('meeting_id', $meeting->id);
        $charged = ['count' => (clone $existing)->count(), 'total' => (float) (clone $existing)->sum('amount'), 'paid' => (float) (clone $existing)->sum('paid_amount')];
        $already = (clone $existing)->pluck('member_id')->flip();
        $out = ['enabled' => false, 'applies' => false, 'reason' => null, 'absent' => [], 'late' => [], 'excused' => 0,
            'amounts' => ['absent' => $cfg['absent'], 'late' => $cfg['late']], 'total' => 0.0, 'charged' => $charged];

        if ($cfg['absent'] <= 0 && $cfg['late'] <= 0) {
            return ['reason' => 'No fines are set. Set them under PTA → Settings → Meeting fines.'] + $out;
        }
        if (! in_array($meeting->type, $cfg['types'], true)) {
            return ['reason' => (PtaMeeting::TYPES[$meeting->type] ?? ucfirst($meeting->type)).' meetings are not fined. Change this under PTA → Settings → Meeting fines.'] + $out;
        }
        $out['enabled'] = true;
        if ($meeting->status !== 'completed') {
            return ['reason' => 'Fines can be charged once the meeting is marked completed, so the attendance is final.'] + $out;
        }

        $rows = PtaMeetingAttendance::where('meeting_id', $meeting->id)
            ->whereHas('member', fn ($q) => $q->where('status', 'active'))
            ->get(['member_id', 'attended', 'checked_in_at', 'rsvp_status', 'excused_at']);
        if (! $rows->where('attended', true)->count()) {
            return ['reason' => 'Nobody was checked in at this meeting, so every parent would be fined. Take the attendance first.'] + $out;
        }

        $lateAt = $meeting->lateAt();
        foreach ($rows as $r) {
            if (isset($already[$r->member_id])) {
                continue;
            }
            if ($r->excused_at) {
                $out['excused']++;
                continue;
            }
            if (! $r->attended) {
                if ($cfg['excuse_apologies'] && $r->rsvp_status === 'no') {
                    $out['excused']++;
                } elseif ($cfg['absent'] > 0) {
                    $out['absent'][] = $r->member_id;
                }
            } elseif ($cfg['late'] > 0 && $r->checked_in_at && $r->checked_in_at->gt($lateAt)) {
                $out['late'][] = $r->member_id;
            }
        }
        $out['applies'] = true;
        $out['total'] = count($out['absent']) * $cfg['absent'] + count($out['late']) * $cfg['late'];

        return $out;
    }

    /** Charge the fines in the plan. Returns how many parents were fined for being absent and late. */
    public function charge(PtaMeeting $meeting): array
    {
        $plan = $this->plan($meeting);
        if (! $plan['applies']) {
            return ['absent' => 0, 'late' => 0, 'total' => 0.0];
        }
        $term = Term::withoutGlobalScopes()->where('school_id', $meeting->school_id)->where('is_active', true)->value('id');
        $now = now();
        foreach (['absent', 'late'] as $kind) {
            $label = $this->label($meeting, $kind);
            foreach (array_chunk($plan[$kind], 500) as $ids) {
                PtaDue::insert(array_map(fn ($id) => [
                    'school_id' => $meeting->school_id, 'member_id' => $id, 'term_id' => $term, 'meeting_id' => $meeting->id,
                    'fine' => $kind, 'label' => $label, 'amount' => $plan['amounts'][$kind], 'paid_amount' => 0,
                    'status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now,
                ], $ids));
            }
        }

        $n = count($plan['absent']) + count($plan['late']);
        if ($n) {
            \App\Models\PtaMoneyLog::record($meeting->school_id, 'fines_charged', 'Fines for '.$meeting->title.': '.count($plan['absent']).' absent, '.count($plan['late']).' late',
                (float) $plan['total'], null, ['meeting_id' => $meeting->id]);
        }

        return ['absent' => count($plan['absent']), 'late' => count($plan['late']), 'total' => $plan['total']];
    }

    /**
     * Everyone a meeting's fines concern: parents who were absent or late
     * (fined or not yet) and those excused, for the review list on the
     * meeting page.
     *
     * @return list<array<string, mixed>>
     */
    public function roster(PtaMeeting $meeting): array
    {
        $lateAt = $meeting->lateAt();
        $rows = PtaMeetingAttendance::where('meeting_id', $meeting->id)
            ->whereHas('member', fn ($q) => $q->where('status', 'active'))
            ->where(fn ($w) => $w->where('attended', false)->orWhere('checked_in_at', '>', $lateAt)->orWhereNotNull('excused_at'))
            ->with('member.user:id,name,phone')->get();
        $fines = PtaDue::withoutGlobalScopes()->where('meeting_id', $meeting->id)->get()->keyBy('member_id');
        $children = app(PtaAttendanceService::class)->children($rows->pluck('member.user_id')->filter()->unique()->values());

        return $rows->map(function (PtaMeetingAttendance $a) use ($fines, $children) {
            $f = $fines[$a->member_id] ?? null;

            return [
                'id' => $a->id,
                'name' => $a->member?->user?->name ?: 'Unnamed member',
                'phone' => $a->member?->user?->phone,
                'children' => collect($children[$a->member?->user_id] ?? [])->pluck('name')->implode(', '),
                'kind' => $a->attended ? 'late' : 'absent',
                'time' => $a->checked_in_at?->format('H:i'),
                'apology' => $a->rsvp_status === 'no',
                'excused' => $a->excused_at ? ($a->excused_reason ?: 'Excused') : null,
                'fine' => $f ? ['amount' => (float) ($f->amount + (float) $f->waived_amount), 'paid' => (float) $f->paid_amount,
                    'waived' => $f->isWaived()] : null,
            ];
        })->sortBy(fn ($r) => [$r['excused'] ? 1 : 0, $r['kind'] === 'late' ? 1 : 0, mb_strtolower($r['name'])])->values()->all();
    }

    /** Excuse a parent from this meeting's fines; a fine already charged and not paid is waived. */
    public function excuse(PtaMeetingAttendance $a, string $reason, ?int $by): void
    {
        $a->update(['excused_reason' => mb_substr(trim($reason) ?: 'Excused', 0, 150), 'excused_at' => now(), 'excused_by' => $by]);
        $fine = PtaDue::withoutGlobalScopes()->where('meeting_id', $a->meeting_id)->where('member_id', $a->member_id)->first();
        if ($fine && ! $fine->isWaived() && $fine->balance() > 0) {
            $fine->waive($by, 'Excused: '.$a->excused_reason);
        }
    }

    public function unexcuse(PtaMeetingAttendance $a): void
    {
        $a->update(['excused_reason' => null, 'excused_at' => null, 'excused_by' => null]);
    }

    /** Remove this meeting's fines that nobody has paid or waived. Returns how many. */
    public function cancelUnpaid(PtaMeeting $meeting): int
    {
        $q = PtaDue::withoutGlobalScopes()->where('meeting_id', $meeting->id)->where('paid_amount', 0)->whereNull('waived_at');
        $sum = (float) (clone $q)->sum('amount');
        $n = $q->delete();
        if ($n) {
            \App\Models\PtaMoneyLog::record($meeting->school_id, 'fines_cancelled', 'Fines for '.$meeting->title.': '.$n.' unpaid cancelled', $sum, null, ['meeting_id' => $meeting->id]);
        }

        return $n;
    }

    /**
     * One line for invitations and reminders, e.g.
     * "Fines: absent GHS 50, late (after 10:30) GHS 20." Null when the meeting isn't fined.
     */
    public function notice(PtaMeeting $meeting, ?School $school = null): ?string
    {
        $school ??= $this->school($meeting);
        $cfg = $school->ptaFines();
        if (! $cfg['notice'] || ! in_array($meeting->type, $cfg['types'], true) || ($cfg['absent'] <= 0 && $cfg['late'] <= 0)) {
            return null;
        }
        $money = fn ($v) => $school->currency().' '.rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        $parts = array_filter([
            $cfg['absent'] > 0 ? 'absent '.$money($cfg['absent']) : null,
            $cfg['late'] > 0 ? 'late (after '.$meeting->lateAt()->format('H:i').') '.$money($cfg['late']) : null,
        ]);

        return 'Fines: '.implode(', ', $parts).'.';
    }

    /**
     * Fines per meeting: parents fined, charged, paid, waived and still owed.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function report(int $schoolId): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('pta_dues as d')->join('pta_meetings as m', 'm.id', '=', 'd.meeting_id')
            ->where('d.school_id', $schoolId)->whereNotNull('d.fine')
            ->groupBy('m.id', 'm.title', 'm.meeting_date', 'm.type')
            ->orderByDesc('m.meeting_date')
            ->selectRaw("m.id, m.title, m.meeting_date, m.type, COUNT(*) as fined,
                SUM(CASE WHEN d.fine = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN d.fine = 'late' THEN 1 ELSE 0 END) as late,
                SUM(d.amount + COALESCE(d.waived_amount, 0)) as charged, SUM(d.paid_amount) as paid,
                SUM(COALESCE(d.waived_amount, 0)) as waived, SUM(d.amount - d.paid_amount) as owed,
                SUM(CASE WHEN d.waived_at IS NOT NULL THEN 1 ELSE 0 END) as waived_count")
            ->get();
    }

    /** "Absent fine: General meeting, 12 Jan" (fits the 80-character bill name). */
    public function label(PtaMeeting $meeting, string $kind): string
    {
        return self::KINDS[$kind].' fine: '.Str::limit($meeting->title, 50, '…').', '.$meeting->meeting_date->format('j M');
    }

    private function school(PtaMeeting $meeting): School
    {
        $school = current_school();

        return $school && $school->id === $meeting->school_id ? $school : School::findOrFail($meeting->school_id);
    }
}
