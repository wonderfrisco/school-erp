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
            ->get(['member_id', 'attended', 'checked_in_at', 'rsvp_status']);
        if (! $rows->where('attended', true)->count()) {
            return ['reason' => 'Nobody was checked in at this meeting, so every parent would be fined. Take the attendance first.'] + $out;
        }

        $lateAt = $meeting->lateAt();
        foreach ($rows as $r) {
            if (isset($already[$r->member_id])) {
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

        return ['absent' => count($plan['absent']), 'late' => count($plan['late']), 'total' => $plan['total']];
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
