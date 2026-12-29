<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Models\AlumniEducation;
use App\Models\AlumniMentor;
use App\Models\AlumniOpportunity;
use App\Models\MentorshipRequest;
use App\Services\AlumniDuesService;
use App\Services\AlumniService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Where alumni are, how engaged each year group is, and what the association has raised. */
class AnalyticsController extends Controller
{
    public function __construct(private AlumniService $alumni, private AlumniDuesService $dues) {}

    public function index(): View
    {
        $this->authorize('view_alumni');

        $confirmed = fn () => Alumni::confirmed();
        $total     = $confirmed()->count();

        $funnel = [
            ['On record',               $total],
            ['Have a phone number',     $confirmed()->whereNotNull('phone_number')->where('phone_number', '!=', '')->count()],
            ['Phone confirmed',         $confirmed()->whereNotNull('contact_verified_at')->count()],
            ['Portal account',          $confirmed()->whereNotNull('user_id')->count()],
            ['Logged in, last 12 months', $confirmed()->where('last_login_at', '>=', now()->subYear())->count()],
            ['Listed in directory',     $confirmed()->where('status', Alumni::STATUS_ACTIVE)->where('directory_visible', true)->count()],
        ];

        $latestDue = AlumniDue::active()->orderByDesc('period_year')->orderByDesc('id')->first();
        $duesByYear = $latestDue ? $this->dues->report($latestDue)['years']->keyBy('year') : collect();

        $givingByYear = AlumniDonation::query()
            ->join('alumni', 'alumni.id', '=', 'alumni_donations.alumni_id')
            ->where('alumni_donations.status', 'success')
            ->groupBy('alumni.graduation_year')
            ->selectRaw('alumni.graduation_year as y, SUM(alumni_donations.amount) as total')
            ->pluck('total', 'y');

        $yearGroups = $confirmed()
            ->groupBy('graduation_year')
            ->select('graduation_year')
            ->selectRaw('COUNT(*) as members')
            ->selectRaw('SUM(CASE WHEN contact_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified')
            ->selectRaw('SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as accounts')
            ->selectRaw('SUM(CASE WHEN phone_number IS NOT NULL AND phone_number != \'\' THEN 1 ELSE 0 END) as phones')
            ->selectRaw('SUM(CASE WHEN last_login_at >= ? THEN 1 ELSE 0 END) as recent', [now()->subYear()])
            ->orderByDesc('graduation_year')
            ->get()
            ->map(function ($r) use ($duesByYear, $givingByYear) {
                $d = $duesByYear->get((string) $r->graduation_year);

                return [
                    'year'     => (string) $r->graduation_year,
                    'members'  => (int) $r->members,
                    'verified' => $r->members ? (int) round($r->verified / $r->members * 100) : 0,
                    'accounts' => $r->members ? (int) round($r->accounts / $r->members * 100) : 0,
                    'phones'   => $r->members ? (int) round($r->phones / $r->members * 100) : 0,
                    'recent'   => $r->members ? (int) round($r->recent / $r->members * 100) : 0,
                    'dues'     => $d && $d['members'] ? (int) round($d['paid_full'] / $d['members'] * 100) : null,
                    'given'    => round((float) ($givingByYear[$r->graduation_year] ?? 0), 2),
                ];
            });

        $regions = $confirmed()->join('ghana_regions', 'ghana_regions.id', '=', 'alumni.region_id')
            ->groupBy('ghana_regions.name')->selectRaw('ghana_regions.name as label, COUNT(*) as total')
            ->orderByDesc('total')->pluck('total', 'label');

        $abroad = $confirmed()->whereNotNull('country')->where('country', '!=', '')->whereRaw('LOWER(country) != ?', ['ghana'])
            ->groupBy('country')->selectRaw('country as label, COUNT(*) as total')
            ->orderByDesc('total')->limit(8)->pluck('total', 'label');

        $institutions = AlumniEducation::query()
            ->groupBy('institution')->selectRaw('institution as label, COUNT(DISTINCT alumni_id) as total')
            ->orderByDesc('total')->limit(10)->pluck('total', 'label');

        // New records per month, last 12 months.
        $since  = now()->subMonths(11)->startOfMonth();
        $added  = $confirmed()->where('created_at', '>=', $since)->get(['created_at', 'signup_source']);
        $growth = collect(range(11, 0))->map(function ($back) use ($added) {
            $m    = now()->subMonths($back)->startOfMonth();
            $rows = $added->filter(fn ($a) => $a->created_at->isSameMonth($m));

            return ['label' => $m->format('M'), 'full' => $m->format('F Y'), 'total' => $rows->count(),
                    'graduation' => $rows->where('signup_source', Alumni::SOURCE_GRADUATION)->count()];
        });

        // Money in, by calendar year: dues and donations on one money axis.
        $duesPerYear  = $this->perYear(AlumniDuePayment::successful()->get(['amount', 'paid_at']));
        $giftsPerYear = $this->perYear(AlumniDonation::successful()->get(['amount', 'paid_at']));
        $thisYear     = (int) now()->format('Y');
        $money = collect(range($thisYear - 5, $thisYear))->map(fn ($y) => [
            'year'  => (string) $y,
            'dues'  => (float) ($duesPerYear[(string) $y] ?? 0),
            'gifts' => (float) ($giftsPerYear[(string) $y] ?? 0),
        ])->map(fn ($r) => $r + ['total' => $r['dues'] + $r['gifts']]);

        $count    = fn (array $f) => $f[1];
        $regionOf = $confirmed()->whereNotNull('region_id')->count();
        $abroadN  = $confirmed()->whereNotNull('country')->where('country', '!=', '')->whereRaw('LOWER(country) != ?', ['ghana'])->count();

        $stats = [
            'total'      => $total,
            'new_12m'    => $confirmed()->where('created_at', '>=', now()->subYear())->count(),
            'confirmed'  => $count($funnel[2]),
            'accounts'   => $count($funnel[3]),
            'active'     => $count($funnel[4]),
            'raised_now' => $money->last()['total'],
            'raised_was' => $money->slice(-2, 1)->first()['total'] ?? 0,
            'raised_all' => (float) $duesPerYear->sum() + (float) $giftsPerYear->sum(),
            'region_known' => $regionOf,
            'abroad'     => $abroadN,
            'countries'  => $abroad->count(),
        ];

        return view('admin.alumni.analytics', [
            'total'        => $total,
            'stats'        => $stats,
            'funnel'       => $funnel,
            'yearGroups'   => $yearGroups,
            'latestDue'    => $latestDue,
            'regions'      => $regions,
            'abroad'       => $abroad,
            'industries'   => $this->alumni->industryBreakdown(10),
            'institutions' => $institutions,
            'growth'       => $growth,
            'money'        => $money,
            'duesPerYear'  => $duesPerYear,
            'giftsPerYear' => $giftsPerYear,
            'mentoring'    => [
                'mentors'       => AlumniMentor::where('status', 'approved')->count(),
                'active'        => MentorshipRequest::where('status', 'accepted')->count(),
                'requests'      => MentorshipRequest::count(),
                'helped'        => MentorshipRequest::whereIn('status', ['accepted', 'closed'])->distinct()->count('student_id'),
                'opportunities' => AlumniOpportunity::live()->count(),
            ],
        ]);
    }

    /** Sum of amounts by calendar year of payment, oldest first. */
    private function perYear(Collection $rows): Collection
    {
        return $rows->filter(fn ($r) => $r->paid_at)
            ->groupBy(fn ($r) => $r->paid_at->format('Y'))
            ->map(fn ($g) => round((float) $g->sum('amount'), 2))
            ->sortKeys();
    }
}
