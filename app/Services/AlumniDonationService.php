<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniProject;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Fundraising projects and donations to them. */
class AlumniDonationService
{
    public const REFERENCE_PREFIX = 'ALD-';
    public const RECEIPT_PREFIX   = 'DN';

    public function __construct(private AssociationPaymentService $payments) {}

    /** Adds `raised_total` (successful donations) to each project. */
    public function withRaised(Builder $query): Builder
    {
        return $query->withSum(['donations as raised_total' => fn ($q) => $q->where('status', 'success')], 'amount');
    }

    // ── Online donation ──────────────────────────────────────────

    /** @return array{url: ?string, error: ?string} */
    public function initiate(School $school, Alumni $alumni, AlumniProject $project, float $amount, bool $anonymous, ?string $message, string $callbackUrl): array
    {
        if (! $this->payments->onlineEnabled($school)) {
            return ['url' => null, 'error' => 'Online giving is not available yet. Please contact the association executives.'];
        }
        if (! $project->acceptsDonations()) {
            return ['url' => null, 'error' => 'This project is not taking donations right now.'];
        }

        $donation = AlumniDonation::create([
            'school_id'         => $school->id,
            'alumni_project_id' => $project->id,
            'alumni_id'         => $alumni->id,
            'amount'            => round($amount, 2),
            'is_anonymous'      => $anonymous,
            'message'           => $message !== null && trim($message) !== '' ? trim($message) : null,
            'reference'         => self::REFERENCE_PREFIX.$alumni->id.'-'.strtoupper(Str::random(10)),
            'method'            => 'online',
            'gateway'           => 'paystack',
            'status'            => 'pending',
        ]);

        return $this->payments->initialize($school, $donation, $this->payments->payerEmail($school, $alumni), $callbackUrl, [
            'type'       => 'alumni_donation',
            'alumni_id'  => $alumni->id,
            'project_id' => $project->id,
            'name'       => $alumni->full_name,
        ]);
    }

    public function settle(AlumniDonation $donation): string
    {
        return $this->payments->settle($donation, self::RECEIPT_PREFIX);
    }

    public function confirm(AlumniDonation $donation, ?string $txId, ?string $channel, array $data = []): bool
    {
        return $this->payments->confirm($donation, $txId, $channel, $data, self::RECEIPT_PREFIX);
    }

    // ── Donations received by the executives ─────────────────────

    public function recordOffline(AlumniProject $project, ?Alumni $alumni, ?string $donorName, ?string $donorPhone, float $amount, string $method, bool $anonymous, ?string $note, User $by): AlumniDonation
    {
        return DB::transaction(function () use ($project, $alumni, $donorName, $donorPhone, $amount, $method, $anonymous, $note, $by) {
            $donation = AlumniDonation::create([
                'school_id'         => $project->school_id,
                'alumni_project_id' => $project->id,
                'alumni_id'         => $alumni?->id,
                'donor_name'        => $alumni ? null : $donorName,
                'donor_phone'       => $alumni ? null : $donorPhone,
                'amount'            => round($amount, 2),
                'is_anonymous'      => $anonymous,
                'method'            => $method,
                'status'            => 'success',
                'note'              => $note,
                'paid_at'           => now(),
                'recorded_by'       => $by->id,
            ]);
            $donation->update(['receipt_number' => $this->payments->receiptNumber($donation, self::RECEIPT_PREFIX)]);

            return $donation;
        });
    }

    // ── Reports ──────────────────────────────────────────────────

    /** @return array{raised: float, donations: int, donors: int, average: float} */
    public function totals(?AlumniProject $project = null): array
    {
        $q = AlumniDonation::successful()->when($project, fn ($q) => $q->where('alumni_project_id', $project->id));

        $raised    = round((float) (clone $q)->sum('amount'), 2);
        $count     = (clone $q)->count();
        $alumni    = (clone $q)->whereNotNull('alumni_id')->distinct()->count('alumni_id');
        $nonAlumni = (clone $q)->whereNull('alumni_id')->count();

        return [
            'raised'    => $raised,
            'donations' => $count,
            'donors'    => $alumni + $nonAlumni,
            'average'   => $count ? round($raised / $count, 2) : 0.0,
        ];
    }

    /**
     * Giving per graduation year (alumni donors only), largest first.
     *
     * @return Collection<int, object{graduation_year: string, total: float, donors: int, donations: int}>
     */
    public function givingByYear(?AlumniProject $project = null, int $limit = 0): Collection
    {
        $rows = AlumniDonation::query()
            ->join('alumni', 'alumni.id', '=', 'alumni_donations.alumni_id')
            ->where('alumni_donations.status', 'success')
            ->when($project, fn ($q) => $q->where('alumni_donations.alumni_project_id', $project->id))
            ->groupBy('alumni.graduation_year')
            ->select('alumni.graduation_year')
            ->selectRaw('SUM(alumni_donations.amount) as total')
            ->selectRaw('COUNT(DISTINCT alumni_donations.alumni_id) as donors')
            ->selectRaw('COUNT(*) as donations')
            ->orderByDesc('total')
            ->when($limit > 0, fn ($q) => $q->limit($limit))
            ->get();

        return $rows->each(function ($r) {
            $r->total     = round((float) $r->total, 2);
            $r->donors    = (int) $r->donors;
            $r->donations = (int) $r->donations;
        });
    }

    /** Recent successful donations for the donor wall. */
    public function wall(AlumniProject $project, int $limit = 30): Collection
    {
        return $project->donations()->successful()
            ->with('alumni:id,full_name,graduation_year')
            ->latest('paid_at')
            ->limit($limit)
            ->get();
    }
}
