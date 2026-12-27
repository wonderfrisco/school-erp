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
            ->orderByDesc('graduation_year')
            ->get()
            ->map(function ($r) use ($duesByYear, $givingByYear) {
                $d = $duesByYear->get((string) $r->graduation_year);

                return [
                    'year'     => (string) $r->graduation_year,
                    'members'  => (int) $r->members,
                    'verified' => $r->members ? (int) round($r->verified / $r->members * 100) : 0,
                    'accounts' => $r->members ? (int) round($r->accounts / $r->members * 100) : 0,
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

        return view('admin.alumni.analytics', [
            'total'        => $total,
            'funnel'       => $funnel,
            'yearGroups'   => $yearGroups,
            'latestDue'    => $latestDue,
            'regions'      => $regions,
            'abroad'       => $abroad,
            'industries'   => $this->alumni->industryBreakdown(10),
            'institutions' => $institutions,
            'duesPerYear'  => $this->perYear(AlumniDuePayment::successful()->get(['amount', 'paid_at'])),
            'giftsPerYear' => $this->perYear(AlumniDonation::successful()->get(['amount', 'paid_at'])),
            'mentoring'    => [
                'mentors'       => AlumniMentor::where('status', 'approved')->count(),
                'active'        => MentorshipRequest::where('status', 'accepted')->count(),
                'requests'      => MentorshipRequest::count(),
                'opportunities' => AlumniOpportunity::live()->count(),
            ],
        ]);
    }

    /** Sum of amounts by calendar year of payment, oldest first, last 6 years. */
    private function perYear(Collection $rows): Collection
    {
        return $rows->filter(fn ($r) => $r->paid_at)
            ->groupBy(fn ($r) => $r->paid_at->format('Y'))
            ->map(fn ($g) => round((float) $g->sum('amount'), 2))
            ->sortKeys()
            ->take(-6);
    }
}
