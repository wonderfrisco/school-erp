<?php

namespace App\Services;

use App\Models\PtaDonation;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaExpense;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\School;
use App\Models\Term;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PTA dues: billing parents (all or chosen groups), cancelling a bill,
 * reminders, and the figures for Finance (who owes by group, a parent's
 * statement, money in and out). Payments and receipts live in
 * PtaPaymentLedger, meeting fines in PtaFineService, online checkout in
 * PtaDuesPaymentService. Each action goes in the money log.
 */
class PtaBillingService
{
    /** How "Who owes, by group" can split the parents. */
    public const GROUP_BY = ['form' => 'Form', 'class' => 'Class', 'board' => 'Day / boarding', 'house' => 'House', 'programme' => 'Programme'];

    /** Which bills a report counts. */
    public const BILLS = ['all' => 'Dues and fines', 'dues' => 'Dues only', 'fines' => 'Meeting fines only'];

    public function __construct(private PtaAudienceService $audience, private PtaSmsQueue $sms) {}

    // ── Billing ─────────────────────────────────────────────────────────────

    /**
     * Bill the chosen parents (all active members, or groups such as Form 1 or
     * day students) for the term: $amount for each current child they are the
     * first guardian of, counting only children in the chosen groups (a parent
     * with 3 children pays 3 × $amount). Only first guardians have accounts, so
     * each child is billed once. Parents who already have a bill with the same
     * name this term are skipped, so billing twice never doubles anyone.
     */
    public function bill(int $schoolId, float $amount, ?int $termId = null, ?array $audience = null, ?string $label = null): array
    {
        $termId = $termId ?? Term::where('is_active', true)->value('id');
        $label = PtaDue::normalLabel($label);
        $batchId = Str::uuid()->toString();
        $plan = $this->plan($schoolId, $termId, $audience, $label);

        $created = 0;
        $total = 0.0;
        $now = now();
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

        if ($created) {
            PtaMoneyLog::record($schoolId, 'bill', ($label ?? PtaDue::DEFAULT_LABEL).' billed to '.number_format($created).' '.Str::plural('parent', $created)
                .' at '.school_currency().' '.number_format($amount, 2).' a child', round($total, 2), null, ['batch_id' => $batchId, 'term_id' => $termId]);
        }

        return ['created' => $created, 'skipped' => $plan['skipped'], 'batch_id' => $batchId, 'total_amount' => round($total, 2)];
    }

    /**
     * Who a bill would charge: [bill => [[id, children], ...], skipped => n, children => n].
     * A parent counts at least one child (e.g. named on the list with no child in the groups).
     */
    public function plan(int $schoolId, ?int $termId, ?array $audience, ?string $label): array
    {
        $label = PtaDue::normalLabel($label);
        $alreadyBilled = PtaDue::withoutGlobalScopes()->where('school_id', $schoolId)->regularDues()
            ->when($termId, fn ($q) => $q->where('term_id', $termId), fn ($q) => $q->whereNull('term_id'))
            ->when($label, fn ($q) => $q->where('label', $label), fn ($q) => $q->whereNull('label'))
            ->pluck('member_id')->flip();
        $childCounts = $this->audience->childCounts($schoolId, $audience);

        $bill = [];
        $skipped = 0;
        foreach ($this->audience->members($schoolId, $audience)->get(['pta_members.id', 'pta_members.user_id']) as $m) {
            if (isset($alreadyBilled[$m->id])) {
                $skipped++;
                continue;
            }
            $bill[] = ['id' => $m->id, 'children' => max(1, (int) ($childCounts[$m->user_id] ?? 0))];
        }

        return ['bill' => $bill, 'skipped' => $skipped, 'children' => array_sum(array_column($bill, 'children'))];
    }

    /**
     * Undo a bill sent to many parents: remove the bills nobody has paid
     * anything on. Bills with a payment stay (cancel those one at a time after
     * refunding). Returns [cancelled, kept].
     */
    public function cancelBatch(string $batchId): array
    {
        $rows = PtaDue::where('batch_id', $batchId);
        $kept = (clone $rows)->where(fn ($w) => $w->where('paid_amount', '>', 0)->orWhereNotNull('waived_at'))->count();
        $gone = (clone $rows)->where('paid_amount', 0)->whereNull('waived_at');
        $first = (clone $gone)->first();
        $sum = (float) (clone $gone)->sum('amount');
        $cancelled = $gone->delete();
        if ($cancelled && $first) {
            PtaMoneyLog::record($first->school_id, 'bill_cancelled', $first->name().': '.number_format($cancelled).' unpaid '.Str::plural('bill', $cancelled).' cancelled',
                $sum, null, ['batch_id' => $batchId]);
        }

        return ['cancelled' => $cancelled, 'kept' => $kept];
    }

    /** Remove one bill that nothing has been paid on. */
    public function cancel(PtaDue $due): bool
    {
        if ($due->paid_amount > 0 || $due->isWaived()) {
            return false;
        }

        PtaMoneyLog::record($due->school_id, 'bill_cancelled', $due->name().' cancelled for '.($due->member?->user?->name ?? 'a parent'),
            (float) $due->amount, $due->member_id, ['due_id' => $due->id]);

        return (bool) $due->delete();
    }

    // ── Reminders ───────────────────────────────────────────────────────────

    /**
     * One reminder per parent who owes and hasn't had one for these bills:
     * their whole balance, with fines and earlier terms' arrears named.
     * Returns how many texts were queued.
     */
    public function sendReminders(int $schoolId, ?School $school = null): int
    {
        $school ??= School::find($schoolId);
        $termId = (int) Term::withoutGlobalScopes()->where('school_id', $schoolId)->where('is_active', true)->value('id');
        $cur = $school?->currency() ?? 'GHS';
        $online = $school && app(PtaDuesPaymentService::class)->onlineEnabled($school);
        $portal = preg_replace('#^https?://#', '', route('parent.login'));

        $query = DB::table('pta_members')
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->join('pta_dues as d', 'd.member_id', '=', 'pta_members.id')
            ->where('pta_members.school_id', $schoolId)
            ->whereIn('d.status', PtaDue::OWING)
            ->whereNotNull('users.phone')->where('users.phone', '!=', '')
            ->groupBy('pta_members.id', 'users.phone', 'users.name')
            ->havingRaw('SUM(CASE WHEN d.reminder_sent = 0 THEN 1 ELSE 0 END) > 0')
            ->selectRaw('pta_members.id, users.phone, users.name, SUM(d.amount - d.paid_amount) as owed, SUM(d.paid_amount) as paid,
                SUM(CASE WHEN d.fine IS NOT NULL THEN d.amount - d.paid_amount ELSE 0 END) as fines,
                SUM(CASE WHEN d.term_id IS NOT NULL AND d.term_id <> ? THEN d.amount - d.paid_amount ELSE 0 END) as arrears,
                GROUP_CONCAT(d.id) as due_ids', [$termId]);

        return $this->sms->queue($schoolId, $query, function ($r) use ($cur, $online, $portal) {
            $money = fn ($v) => $cur.' '.number_format((float) $v, 2);
            $incl = array_filter([
                $r->arrears > 0 ? $money($r->arrears).' from earlier terms' : null,
                $r->fines > 0 ? $money($r->fines).' meeting fines' : null,
            ]);
            $msg = "PTA DUES REMINDER\n"
                .'Dear '.($r->name ?: 'Parent').",\n"
                .'Your PTA balance is '.$money($r->owed).($incl ? ' (incl. '.implode(', ', $incl).')' : '').".\n"
                .($r->paid > 0 ? 'Paid so far: '.$money($r->paid).".\n" : '')
                .($online
                    ? "Pay online (MoMo/card): {$portal} - sign in with this phone number. Or pay at the school office. Thank you."
                    : 'Please pay at the school office at your earliest convenience. Thank you.');

            return [$r->phone, $msg, array_map('intval', explode(',', (string) $r->due_ids))];
        }, null, 'pta_dues');
    }

    // ── Reports ─────────────────────────────────────────────────────────────

    /**
     * Billed, paid, waived and owed per form / class / day-boarding / house /
     * programme. A parent counts in each group one of their current children is
     * in, so a parent with children in two forms shows in both; the total row
     * counts everyone once.
     *
     * @return array{rows: list<array<string, mixed>>, total: array<string, mixed>, overlap: bool}
     */
    public function collections(int $schoolId, string $by, string $bills = 'all'): array
    {
        $by = isset(self::GROUP_BY[$by]) ? $by : 'form';
        $termId = (int) Term::where('is_active', true)->value('id');
        $totals = DB::table('pta_dues')->where('school_id', $schoolId)
            ->when($bills === 'dues', fn ($q) => $q->whereNull('fine'))
            ->when($bills === 'fines', fn ($q) => $q->whereNotNull('fine'))
            ->groupBy('member_id')
            ->selectRaw('member_id, SUM(amount + COALESCE(waived_amount, 0)) as billed, SUM(paid_amount) as paid,
                SUM(COALESCE(waived_amount, 0)) as waived, SUM(amount - paid_amount) as owed,
                SUM(CASE WHEN term_id IS NOT NULL AND term_id <> ? THEN amount - paid_amount ELSE 0 END) as arrears', [$termId])
            ->get()->keyBy('member_id');

        $col = ['form' => 'c.level_number', 'class' => 's.class_id', 'board' => 's.status', 'house' => 's.house_id', 'programme' => 's.program_id'][$by];
        $links = DB::table('pta_members as m')
            ->join('guardians as g', 'g.user_id', '=', 'm.user_id')
            ->join('students as s', 's.id', '=', 'g.student_id')
            ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
            ->where('m.school_id', $schoolId)->where('s.is_active', true)->whereNull('s.deleted_at')
            ->whereIn('m.id', $totals->keys())
            ->distinct()->get(['m.id as member_id', DB::raw("$col as k")]);
        $names = $this->groupNames($schoolId, $by);

        $groups = [];
        $seen = [];
        foreach ($links as $l) {
            $key = $l->k === null ? '' : (string) $l->k;
            $groups[$key][] = $l->member_id;
            $seen[$l->member_id] = ($seen[$l->member_id] ?? 0) + 1;
        }
        $noChild = $totals->keys()->reject(fn ($id) => isset($seen[$id]))->all();
        if ($noChild) {
            $groups['—'] = $noChild;
        }
        $sum = function (array $ids) use ($totals) {
            $r = collect($ids)->unique()->map(fn ($id) => $totals[$id]);
            $billed = (float) $r->sum('billed');
            $paid = (float) $r->sum('paid');
            $waived = (float) $r->sum('waived');

            return ['parents' => $r->count(), 'owing' => $r->filter(fn ($t) => $t->owed > 0)->count(),
                'billed' => $billed, 'paid' => $paid, 'waived' => $waived, 'owed' => (float) $r->sum('owed'), 'arrears' => (float) $r->sum('arrears'),
                'pct' => $billed - $waived > 0 ? (int) floor($paid / ($billed - $waived) * 100) : 0];
        };

        $rows = collect($groups)->map(fn ($ids, $key) => ['key' => $key, 'name' => match (true) {
            $key === '—' => 'No current child',
            $key === '' => 'Not set',
            default => $names[$key] ?? $key,
        }] + $sum($ids))
            // named groups first (Form 1, Form 2… in number order), then "Not set" and "No current child"
            ->sort(fn ($a, $b) => in_array($a['key'], ['', '—'], true) <=> in_array($b['key'], ['', '—'], true) ?: strnatcmp($a['name'], $b['name']))
            ->values()->all();

        return ['rows' => $rows, 'total' => $sum($totals->keys()->all()), 'overlap' => collect($seen)->contains(fn ($n) => $n > 1)];
    }

    /** key => readable name for a "by" grouping. */
    private function groupNames(int $schoolId, string $by): array
    {
        return match ($by) {
            'form' => DB::table('classes')->where('school_id', $schoolId)->whereNotNull('level_number')->distinct()->pluck('level_number')
                ->mapWithKeys(fn ($l) => [(string) $l => 'Form '.$l])->all(),
            'class' => DB::table('classes')->where('school_id', $schoolId)->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all(),
            'house' => DB::table('houses')->where('school_id', $schoolId)->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => PtaAudienceService::readable($n)])->all(),
            'programme' => DB::table('programs')->where('school_id', $schoolId)->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => PtaAudienceService::readable($n)])->all(),
            default => PtaAudienceService::STATUSES,
        };
    }

    /**
     * Everything a parent has been billed and has paid, for the printed
     * statement (the same page for the office and the parent portal).
     *
     * @return array<string, mixed>
     */
    public function statement(PtaMember $member): array
    {
        $member->loadMissing('user:id,name,phone,email');
        $dues = $member->dues()->withoutGlobalScopes()->with(['term:id,name', 'meeting:id,title,meeting_date'])->orderBy('created_at')->orderBy('id')->get();

        return [
            'member' => $member,
            'school' => School::find($member->school_id),
            'dues' => $dues,
            'payments' => app(PtaPaymentLedger::class)->history($member)->sortBy('paid_at')->values(),
            'children' => DB::table('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')->leftJoin('classes as c', 'c.id', '=', 's.class_id')
                ->where('g.user_id', $member->user_id)->where('s.is_active', true)->distinct()->get(['s.full_name', 'c.name as class_name']),
            'activeTerm' => (int) Term::withoutGlobalScopes()->where('school_id', $member->school_id)->where('is_active', true)->value('id'),
            'billed' => (float) $dues->sum(fn ($d) => $d->amount + (float) $d->waived_amount),
            'paid' => (float) $dues->sum('paid_amount'),
            'waived' => (float) $dues->sum('waived_amount'),
            'owed' => (float) $dues->sum(fn ($d) => $d->balance()),
        ];
    }

    /** What a receipt page shows: the payment with its bills, and the parent's balance now. */
    public function receipt(PtaDuePayment $payment): array
    {
        $payment->loadMissing(['member' => fn ($q) => $q->withoutGlobalScopes(), 'member.user:id,name,phone', 'recorder:id,name', 'allocations.due' => fn ($q) => $q->withoutGlobalScopes()]);

        return [
            'payment' => $payment,
            'school' => School::find($payment->school_id),
            'balance' => (float) PtaDue::withoutGlobalScopes()->where('member_id', $payment->member_id)->owing()->sum(DB::raw('amount - paid_amount')),
        ];
    }

    /** Money in (dues by last payment month, donations) and out (expenses) for the last few months. */
    public function moneyTrend(int $months = 6): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $key = fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m');
        $dues = PtaDue::where('payment_date', '>=', $start)->where('paid_amount', '>', 0)->get(['payment_date', 'paid_amount'])
            ->groupBy(fn ($r) => $key($r->payment_date))->map->sum('paid_amount');
        $gifts = PtaDonation::where('donation_date', '>=', $start)->get(['donation_date', 'amount'])
            ->groupBy(fn ($r) => $key($r->donation_date))->map->sum('amount');
        $spent = PtaExpense::where('expense_date', '>=', $start)->where('approval_status', '!=', 'rejected')->get(['expense_date', 'amount'])
            ->groupBy(fn ($r) => $key($r->expense_date))->map->sum('amount');

        return collect(range(0, $months - 1))->map(function ($i) use ($start, $dues, $gifts, $spent) {
            $m = $start->copy()->addMonths($i);
            $k = $m->format('Y-m');

            return [
                'label' => $m->format('M'), 'full' => $m->format('F Y'), 'now' => $m->isSameMonth(now()),
                'dues' => (float) ($dues[$k] ?? 0), 'gifts' => (float) ($gifts[$k] ?? 0),
                'in' => (float) ($dues[$k] ?? 0) + (float) ($gifts[$k] ?? 0), 'out' => (float) ($spent[$k] ?? 0),
            ];
        });
    }
}
