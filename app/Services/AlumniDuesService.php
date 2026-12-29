<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Models\School;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alumni association dues. Online payments go through the school's Paystack
 * integration but are split entirely into the association's own subaccount,
 * so the money never lands in the school's account.
 */
class AlumniDuesService
{
    public const REFERENCE_PREFIX = 'ALM-';

    public const RECEIPT_PREFIX = 'AD';

    public function __construct(private AssociationPaymentService $payments) {}

    // ── Payment account ──────────────────────────────────────────

    public function subaccount(School $school): string
    {
        return $this->payments->subaccount($school);
    }

    public function onlineEnabled(School $school): bool
    {
        return $this->payments->onlineEnabled($school);
    }

    // ── Balances ─────────────────────────────────────────────────

    public function paid(AlumniDue $due, Alumni $alumni): float
    {
        return (float) AlumniDuePayment::successful()
            ->where('alumni_due_id', $due->id)
            ->where('alumni_id', $alumni->id)
            ->sum('amount');
    }

    public function balance(AlumniDue $due, Alumni $alumni): float
    {
        return max(0.0, round((float) $due->amount - $this->paid($due, $alumni), 2));
    }

    /**
     * Active dues that apply to this alumnus, each with paid / balance set.
     *
     * @return Collection<int, AlumniDue>
     */
    public function duesFor(Alumni $alumni): Collection
    {
        $dues = AlumniDue::active()
            ->appliesToYear((string) $alumni->graduation_year)
            ->orderByDesc('period_year')
            ->orderBy('due_date')
            ->get();

        $paid = AlumniDuePayment::successful()
            ->where('alumni_id', $alumni->id)
            ->whereIn('alumni_due_id', $dues->pluck('id'))
            ->groupBy('alumni_due_id')
            ->selectRaw('alumni_due_id, SUM(amount) as total')
            ->pluck('total', 'alumni_due_id');

        return $dues->each(function (AlumniDue $due) use ($paid) {
            $due->paid    = round((float) ($paid[$due->id] ?? 0), 2);
            $due->balance = max(0.0, round((float) $due->amount - $due->paid, 2));
        });
    }

    /** Active alumni the due applies to. */
    public function membersQuery(AlumniDue $due, ?string $year = null): Builder
    {
        return Alumni::query()
            ->where('status', Alumni::STATUS_ACTIVE)
            ->when($due->from_year, fn (Builder $q, $from) => $q->where('graduation_year', '>=', $from))
            ->when($due->to_year, fn (Builder $q, $to) => $q->where('graduation_year', '<=', $to))
            ->when($year, fn (Builder $q, $y) => $q->where('graduation_year', $y));
    }

    /** Members who have not paid the full amount, with what they paid as `paid`. */
    public function owingQuery(AlumniDue $due, ?string $year = null): Builder
    {
        $fullyPaid = AlumniDuePayment::query()
            ->select('alumni_id')
            ->where('alumni_due_id', $due->id)
            ->where('status', 'success')
            ->groupBy('alumni_id')
            // Numeric literal, not a binding: SQLite compares a bound float as text.
            ->havingRaw('SUM(amount) >= '.sprintf('%.2F', (float) $due->amount));

        return $this->membersQuery($due, $year)
            ->whereNotIn('id', $fullyPaid)
            ->withSum(['duePayments as paid' => fn ($q) => $q->where('alumni_due_id', $due->id)->where('status', 'success')], 'amount');
    }

    /**
     * Collection per year group for one due.
     *
     * @return array{years: Collection, totals: array}
     */
    public function report(AlumniDue $due): array
    {
        $members = $this->membersQuery($due)->get(['id', 'graduation_year']);

        $paid = AlumniDuePayment::successful()
            ->where('alumni_due_id', $due->id)
            ->groupBy('alumni_id')
            ->selectRaw('alumni_id, SUM(amount) as total')
            ->pluck('total', 'alumni_id');

        $amount = (float) $due->amount;

        $years = $members->groupBy('graduation_year')->map(function (Collection $group, $year) use ($paid, $amount) {
            $sums = $group->map(fn ($a) => (float) ($paid[$a->id] ?? 0));

            return [
                'year'      => (string) $year,
                'members'   => $group->count(),
                'paid_full' => $sums->filter(fn ($s) => $s + 0.005 >= $amount)->count(),
                'part_paid' => $sums->filter(fn ($s) => $s > 0 && $s + 0.005 < $amount)->count(),
                'owing'     => $sums->filter(fn ($s) => $s + 0.005 < $amount)->count(),
                'collected' => round($sums->sum(), 2),
                'expected'  => round($group->count() * $amount, 2),
            ];
        })->sortKeysDesc()->values();

        return [
            'years'  => $years,
            'totals' => [
                'members'   => $years->sum('members'),
                'paid_full' => $years->sum('paid_full'),
                'part_paid' => $years->sum('part_paid'),
                'owing'     => $years->sum('owing'),
                'collected' => round((float) AlumniDuePayment::successful()->where('alumni_due_id', $due->id)->sum('amount'), 2),
                'expected'  => round($years->sum('expected'), 2),
            ],
        ];
    }

    /** Normalised, de-duplicated phones of members who still owe. */
    public function owingPhones(AlumniDue $due, ?string $year = null): array
    {
        return $this->owingQuery($due, $year)
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->pluck('phone_number')
            ->map(fn ($p) => PhoneNumber::normalizeGhana((string) $p))
            ->filter()
            ->unique()
            ->values()
            ->pipe(fn ($phones) => app(AlumniCampaignService::class)->withoutOptOuts($phones->all()));
    }

    // ── Online payment ───────────────────────────────────────────

    /**
     * Start a Paystack payment of the remaining balance.
     *
     * @return array{url: ?string, error: ?string}
     */
    public function initiate(School $school, Alumni $alumni, AlumniDue $due, string $callbackUrl): array
    {
        if (! $this->onlineEnabled($school)) {
            return ['url' => null, 'error' => 'Online payment of dues is not available yet. Please pay through your association executives.'];
        }

        $balance = $this->balance($due, $alumni);
        if ($balance <= 0) {
            return ['url' => null, 'error' => 'You have already paid these dues in full.'];
        }

        $reference = self::REFERENCE_PREFIX.$alumni->id.'-'.strtoupper(Str::random(10));

        $payment = AlumniDuePayment::create([
            'school_id'     => $school->id,
            'alumni_due_id' => $due->id,
            'alumni_id'     => $alumni->id,
            'reference'     => $reference,
            'amount'        => $balance,
            'method'        => 'online',
            'gateway'       => 'paystack',
            'status'        => 'pending',
        ]);

        return $this->payments->initialize($school, $payment, $this->payments->payerEmail($school, $alumni), $callbackUrl, [
            'type'      => 'alumni_dues',
            'alumni_id' => $alumni->id,
            'due_id'    => $due->id,
            'name'      => $alumni->full_name,
        ]);
    }

    public function settle(AlumniDuePayment $payment): string
    {
        return $this->payments->settle($payment, self::RECEIPT_PREFIX);
    }

    public function confirm(AlumniDuePayment $payment, ?string $txId, ?string $channel, array $data = []): bool
    {
        return $this->payments->confirm($payment, $txId, $channel, $data, self::RECEIPT_PREFIX);
    }

    // ── Payments taken by the executives ─────────────────────────

    public function recordOffline(AlumniDue $due, Alumni $alumni, float $amount, string $method, ?string $note, User $by): AlumniDuePayment
    {
        return DB::transaction(function () use ($due, $alumni, $amount, $method, $note, $by) {
            $payment = AlumniDuePayment::create([
                'school_id'     => $due->school_id,
                'alumni_due_id' => $due->id,
                'alumni_id'     => $alumni->id,
                'amount'        => round($amount, 2),
                'method'        => $method,
                'status'        => 'success',
                'note'          => $note,
                'paid_at'       => now(),
                'recorded_by'   => $by->id,
            ]);
            $payment->update(['receipt_number' => $this->payments->receiptNumber($payment, self::RECEIPT_PREFIX)]);

            return $payment;
        });
    }
}
