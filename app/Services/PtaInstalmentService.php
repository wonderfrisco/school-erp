<?php

namespace App\Services;

use App\Models\PtaDue;
use App\Models\PtaInstalment;
use App\Models\PtaInstalmentPlan;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Splitting a parent's PTA balance into dated parts. Nothing is billed again:
 * the plan only sets when each part is expected. Progress counts what has been
 * paid or waived on the parent's bills since the plan began, so any payment,
 * at the office or online, counts towards the next part.
 */
class PtaInstalmentService
{
    /** How far apart the parts are. */
    public const INTERVALS = ['week' => 'Every week', 'fortnight' => 'Every 2 weeks', 'month' => 'Every month'];

    /** Reminders go this many days before a part is due. */
    public const REMIND_DAYS_BEFORE = 2;

    public function __construct(private PtaSmsQueue $sms) {}

    public function active(PtaMember $member): ?PtaInstalmentPlan
    {
        return PtaInstalmentPlan::withoutGlobalScopes()->where('member_id', $member->id)->where('status', 'active')->with('instalments')->latest('id')->first();
    }

    /** Split everything the member owes now into $parts parts, the first on $start. */
    public function create(PtaMember $member, int $parts, Carbon $start, string $interval, bool $remind, ?string $note = null): PtaInstalmentPlan
    {
        $owed = $this->owed($member);
        if ($owed <= 0) {
            throw ValidationException::withMessages(['parts' => 'This parent owes nothing, so there is nothing to split.']);
        }
        if ($this->active($member)) {
            throw ValidationException::withMessages(['parts' => 'This parent already has a plan. Cancel it first to make a new one.']);
        }
        $parts = max(2, min(12, $parts));
        $interval = isset(self::INTERVALS[$interval]) ? $interval : 'month';

        return DB::transaction(function () use ($member, $parts, $start, $interval, $remind, $note, $owed) {
            $plan = PtaInstalmentPlan::create([
                'school_id' => $member->school_id, 'member_id' => $member->id, 'created_by' => auth()->guard('web')->id(),
                'total' => $owed, 'credited_at_start' => $this->credited($member), 'remind' => $remind, 'status' => 'active',
                'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 150) : null,
            ]);
            $each = floor($owed / $parts * 100) / 100;
            for ($i = 0; $i < $parts; $i++) {
                $date = match ($interval) {
                    'week' => $start->copy()->addWeeks($i),
                    'fortnight' => $start->copy()->addWeeks($i * 2),
                    default => $start->copy()->addMonthsNoOverflow($i),
                };
                // the last part takes what rounding left over
                $amount = $i === $parts - 1 ? round($owed - $each * ($parts - 1), 2) : $each;
                PtaInstalment::create(['plan_id' => $plan->id, 'due_date' => $date->toDateString(), 'amount' => $amount]);
            }
            PtaMoneyLog::record($member->school_id, 'plan_created', 'Instalment plan for '.($member->user?->name ?? 'a parent').': '.$parts.' parts, '
                .strtolower(self::INTERVALS[$interval]).' from '.$start->format('j M Y'), $owed, $member->id, ['plan_id' => $plan->id]);

            return $plan->load('instalments');
        });
    }

    public function cancel(PtaInstalmentPlan $plan): void
    {
        $plan->update(['status' => 'cancelled']);
        PtaMoneyLog::record($plan->school_id, 'plan_cancelled', 'Instalment plan cancelled for '.($plan->member?->user?->name ?? 'a parent'),
            (float) $plan->total, $plan->member_id, ['plan_id' => $plan->id]);
    }

    /**
     * Where the plan stands: each part with its state (paid, part paid, due,
     * overdue, upcoming), what has been paid towards it and what is next.
     *
     * @return array{paid: float, left: float, pct: int, done: bool, overdue: float, next: ?array, parts: list<array>}
     */
    public function progress(PtaInstalmentPlan $plan): array
    {
        $member = $plan->relationLoaded('member') && $plan->member ? $plan->member : PtaMember::withoutGlobalScopes()->find($plan->member_id);
        $paid = $member ? max(0, round($this->credited($member) - (float) $plan->credited_at_start, 2)) : 0.0;
        $paid = min($paid, (float) $plan->total);
        if ($member && $this->owed($member) <= 0) {
            $paid = (float) $plan->total;   // nothing left on their bills (e.g. a bill was cancelled)
        }
        $cum = 0.0;
        $parts = [];
        $next = null;
        $overdue = 0.0;
        foreach ($plan->instalments as $i) {
            $before = $cum;
            $cum = round($cum + (float) $i->amount, 2);
            $towards = round(max(0, min((float) $i->amount, $paid - $before)), 2);
            $short = round((float) $i->amount - $towards, 2);
            $state = match (true) {
                $short <= 0 => 'paid',
                $i->due_date->lt(today()) => 'overdue',
                $i->due_date->lte(today()->addDays(self::REMIND_DAYS_BEFORE)) => 'due',
                $towards > 0 => 'partial',
                default => 'upcoming',
            };
            if ($state === 'overdue') {
                $overdue = round($overdue + $short, 2);
            }
            $row = ['id' => $i->id, 'date' => $i->due_date, 'amount' => (float) $i->amount, 'paid' => $towards, 'short' => $short, 'state' => $state];
            if (! $next && $short > 0) {
                $next = $row;
            }
            $parts[] = $row;
        }

        return [
            'paid' => $paid, 'left' => round((float) $plan->total - $paid, 2), 'done' => $paid >= (float) $plan->total,
            'pct' => (float) $plan->total > 0 ? (int) floor($paid / (float) $plan->total * 100) : 100,
            'overdue' => $overdue, 'next' => $next, 'parts' => $parts,
        ];
    }

    /**
     * Active plans for Finance, overdue first, then by the next date.
     *
     * @return array{rows: Collection, count: int, overdue: int}
     */
    public function overview(int $schoolId, int $limit = 8): array
    {
        $plans = PtaInstalmentPlan::where('school_id', $schoolId)->where('status', 'active')
            ->with(['instalments', 'member.user:id,name,phone'])->get()
            ->map(fn ($p) => ['plan' => $p, 'progress' => $this->progress($p)])
            ->reject(fn ($r) => $r['progress']['done']);

        return [
            'rows' => $plans->sortBy(fn ($r) => ($r['progress']['overdue'] > 0 ? '0' : '1').($r['progress']['next']['date'] ?? now()->addYears(5))->format('Ymd'))->values()->take($limit),
            'count' => $plans->count(),
            'overdue' => $plans->filter(fn ($r) => $r['progress']['overdue'] > 0)->count(),
        ];
    }

    /**
     * Text parents whose next part is due within REMIND_DAYS_BEFORE days and
     * not yet paid, once per part. Runs daily for every school. Returns how many.
     */
    public function sendReminders(): int
    {
        $sent = 0;
        PtaInstalmentPlan::withoutGlobalScopes()->where('status', 'active')->where('remind', true)
            ->whereHas('instalments', fn ($q) => $q->whereNull('reminded_at')->whereBetween('due_date', [today()->toDateString(), today()->addDays(self::REMIND_DAYS_BEFORE)->toDateString()]))
            ->with(['instalments', 'member' => fn ($q) => $q->withoutGlobalScopes(), 'member.user:id,name,phone'])
            ->chunkById(200, function ($plans) use (&$sent) {
                foreach ($plans as $plan) {
                    $p = $this->progress($plan);
                    if ($p['done']) {
                        $plan->update(['status' => 'done']);
                        continue;
                    }
                    $part = collect($p['parts'])->first(fn ($r) => $r['short'] > 0 && in_array($r['state'], ['due', 'partial', 'upcoming'], true)
                        && $r['date']->lte(today()->addDays(self::REMIND_DAYS_BEFORE)) && $r['date']->gte(today()));
                    $inst = $part ? $plan->instalments->firstWhere('id', $part['id']) : null;
                    if (! $inst || $inst->reminded_at) {
                        continue;
                    }
                    $phone = $plan->member?->user?->phone;
                    $school = School::find($plan->school_id);
                    if ($phone && $school) {
                        $cur = $school->currency();
                        $this->sms->one($school->id, $phone, Str::limit($school->name, 40, '').' PTA: Dear '.($plan->member->user->name ?: 'Parent')
                            .', your instalment of '.$cur.' '.number_format($part['short'], 2).' is due on '.$part['date']->format('j M').'. Plan balance '
                            .$cur.' '.number_format($p['left'], 2).'. Thank you.');
                        $sent++;
                    }
                    $inst->update(['reminded_at' => now()]);
                }
            });

        return $sent;
    }

    private function owed(PtaMember $member): float
    {
        return round((float) PtaDue::withoutGlobalScopes()->where('member_id', $member->id)->owing()->sum(DB::raw('amount - paid_amount')), 2);
    }

    /** Everything paid or waived on the member's bills so far. */
    private function credited(PtaMember $member): float
    {
        return round((float) PtaDue::withoutGlobalScopes()->where('member_id', $member->id)->sum(DB::raw('paid_amount + COALESCE(waived_amount, 0)')), 2);
    }
}
