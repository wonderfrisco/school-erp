<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniCampaign;
use App\Models\AlumniDonation;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Models\AlumniMentor;
use App\Models\AlumniOfficer;
use App\Models\AlumniOpportunity;
use App\Models\AlumniProject;
use App\Services\AlumniDonationService;
use App\Services\AlumniDuesService;
use App\Services\AlumniService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The alumni hub: what needs doing, how reachable and engaged alumni are,
 * what the association has raised, and what happened recently.
 */
class OverviewController extends Controller
{
    public function __construct(
        private AlumniService $alumni,
        private AlumniDuesService $dues,
        private AlumniDonationService $donations,
    ) {}

    public function index(): View
    {
        $this->authorize('view_alumni');

        $user       = auth()->user();
        $canManage  = $user->can('manage_alumni');
        $canFinance = $user->can('manage_alumni_finance');
        $canSignups = $user->can('approve_alumni_signups');
        $canMessage = $user->can('send_alumni_messages');

        $stats = $this->alumni->stats();
        $stats['active_90'] = Alumni::confirmed()->where('last_login_at', '>=', now()->subDays(90))->count();
        $stats['new_30']    = Alumni::confirmed()->where('created_at', '>=', now()->subDays(30))->count();

        $funnel = [
            ['label' => 'On record',             'value' => $stats['total'],        'hint' => 'Every confirmed alumnus'],
            ['label' => 'Have a phone',          'value' => $stats['with_phone'],   'hint' => 'Can be reached by SMS'],
            ['label' => 'Phone confirmed',       'value' => $stats['verified'],     'hint' => 'Signed in with an SMS code at least once'],
            ['label' => 'Portal account',        'value' => $stats['with_account'], 'hint' => 'Has an alumni portal login'],
            ['label' => 'Active in 90 days',     'value' => $stats['active_90'],    'hint' => 'Signed in to the portal recently'],
        ];

        $cohorts = $this->cohortReach(12);
        $money   = $canFinance ? $this->money() : null;

        return view('admin.alumni.overview', [
            'stats'      => $stats,
            'funnel'     => $funnel,
            'cohorts'    => $cohorts,
            'money'      => $money,
            'attention'  => $this->attention($stats, $money, $canManage, $canFinance, $canSignups),
            'insights'   => $this->insights($stats, $cohorts, $canMessage, $canManage),
            'activity'   => $this->activity($canFinance),
            'modules'    => $this->modules($stats, $canManage, $canFinance, $canMessage),
            'programmes' => $this->alumni->programmeBreakdown(6),
            'industries' => $this->alumni->industryBreakdown(6),
            'perms'      => compact('canManage', 'canFinance', 'canSignups', 'canMessage'),
        ]);
    }

    /**
     * Members per graduation year split by how they can be reached:
     * confirmed phone, phone not yet confirmed, no phone.
     */
    private function cohortReach(int $limit): Collection
    {
        return Alumni::confirmed()
            ->groupBy('graduation_year')
            ->select('graduation_year')
            ->selectRaw('COUNT(*) as members')
            ->selectRaw('SUM(CASE WHEN contact_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified')
            ->selectRaw("SUM(CASE WHEN contact_verified_at IS NULL AND phone_number IS NOT NULL AND phone_number != '' THEN 1 ELSE 0 END) as phone_only")
            ->selectRaw('SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as accounts')
            ->orderByDesc('graduation_year')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($r) {
                $members = (int) $r->members;
                $verified = (int) $r->verified;
                $phoneOnly = (int) $r->phone_only;

                return [
                    'year'       => (string) $r->graduation_year,
                    'members'    => $members,
                    'verified'   => $verified,
                    'phone_only' => $phoneOnly,
                    'no_phone'   => max(0, $members - $verified - $phoneOnly),
                    'accounts'   => (int) $r->accounts,
                    'reach'      => $members ? (int) round(($verified + $phoneOnly) / $members * 100) : 0,
                ];
            });
    }

    private function money(): array
    {
        $year = now()->year;
        $sumIn = fn ($model, int $y) => round((float) $model::successful()->whereYear('paid_at', $y)->sum('amount'), 2);

        $latestDue = AlumniDue::active()->orderByDesc('period_year')->orderByDesc('id')->first();
        $dueTotals = $latestDue ? $this->dues->report($latestDue)['totals'] : null;

        $projects = $this->donations->withRaised(AlumniProject::query()->where('status', 'active'))
            ->orderByRaw('CASE WHEN ends_on IS NULL THEN 1 ELSE 0 END')->orderBy('ends_on')
            ->limit(3)
            ->get(['id', 'title', 'target_amount', 'ends_on', 'status']);

        return [
            'currency'       => current_school()?->currency() ?? config('school-erp.documents.currency', 'GHS'),
            'dues_year'      => $sumIn(AlumniDuePayment::class, $year),
            'dues_last'      => $sumIn(AlumniDuePayment::class, $year - 1),
            'gifts_year'     => $sumIn(AlumniDonation::class, $year),
            'gifts_last'     => $sumIn(AlumniDonation::class, $year - 1),
            'donors_year'    => AlumniDonation::successful()->whereYear('paid_at', $year)->distinct()->count('alumni_id'),
            'due'            => $latestDue,
            'due_totals'     => $dueTotals,
            'projects'       => $projects,
        ];
    }

    /** Things waiting for someone, most urgent first. Only what this user can act on. */
    private function attention(array $stats, ?array $money, bool $canManage, bool $canFinance, bool $canSignups): array
    {
        $items = [];
        $add = function (bool $when, int $count, string $tone, string $title, string $text, string $url, string $cta) use (&$items) {
            if ($when && $count > 0) {
                $items[] = compact('count', 'tone', 'title', 'text', 'url', 'cta');
            }
        };

        $add($canManage, $stats['removal_requests'], 'red', 'Data removal requests',
            'Alumni asked for their details to be removed. Handle these promptly.',
            route('admin.alumni.directory.index', ['removal' => 1]), 'Review');

        $add($canSignups, $stats['pending'], 'amber', 'Sign-ups to approve',
            'People who say they are alumni are waiting to be let in.',
            route('admin.alumni.signups.index'), 'Approve');

        if ($canManage) {
            $add(true, AlumniMentor::where('status', 'pending')->count(), 'amber', 'Mentor applications',
                'Alumni offered to mentor students and need a review.',
                route('admin.alumni.mentorship.index'), 'Review');

            $add(true, AlumniOpportunity::where('status', 'pending')->count(), 'amber', 'Opportunities to check',
                'Jobs and openings posted by alumni, waiting before they go live.',
                route('admin.alumni.opportunities.index'), 'Check');
        }

        if ($canFinance && $money) {
            if ($money['due'] && $money['due_totals']) {
                $owing = (int) $money['due_totals']['owing'];
                $add(true, $owing, 'blue', 'Owing on '.$money['due']->title,
                    'Members still owe on the current dues. A reminder SMS usually brings a wave of payments.',
                    route('admin.alumni.dues.show', $money['due']), 'Open');
            }

            $ending = AlumniProject::where('status', 'active')->whereNotNull('ends_on')
                ->whereBetween('ends_on', [today(), today()->addDays(14)])->count();
            $add(true, $ending, 'blue', 'Appeals ending soon',
                'Fundraising appeals close within two weeks. A last call often helps.',
                route('admin.alumni.fundraising.index'), 'Open');
        }

        if ($canManage) {
            $add(true, AlumniCampaign::where('status', 'failed')->where('created_at', '>=', now()->subDays(30))->count(), 'red',
                'SMS campaigns failed',
                'Messages in the last 30 days did not go out. Check the SMS balance and settings.',
                route('admin.alumni.communication.index'), 'See');
        }

        $rank = ['red' => 0, 'amber' => 1, 'blue' => 2];
        usort($items, fn ($a, $b) => $rank[$a['tone']] <=> $rank[$b['tone']]);

        return $items;
    }

    /** Short, specific suggestions computed from the numbers. */
    private function insights(array $stats, Collection $cohorts, bool $canMessage, bool $canManage): array
    {
        $out = [];
        $total = max($stats['total'], 1);
        if ($stats['total'] === 0) {
            return $out;
        }

        $newest = $cohorts->last();
        if ($newest && $newest['members'] >= 5 && $newest['reach'] < 70) {
            $out[] = [
                'icon' => 'phone',
                'text' => "Only {$newest['reach']}% of the Class of {$newest['year']} can be reached by SMS. Ask the class representatives to collect numbers before they scatter.",
                'url'  => route('admin.alumni.year-groups.show', $newest['year']),
                'cta'  => 'Open year group',
            ];
        }

        $unconfirmed = $stats['with_phone'] - $stats['verified'];
        if ($canMessage && $unconfirmed > 0 && $unconfirmed / $total >= 0.2) {
            $out[] = [
                'icon' => 'chat',
                'text' => number_format($unconfirmed).' alumni have a phone number that was never confirmed. An SMS inviting them to the portal confirms it the first time they sign in.',
                'url'  => route('admin.alumni.communication.index'),
                'cta'  => 'Write an SMS',
            ];
        }

        $dormant = $stats['with_account'] - $stats['active_90'];
        if ($stats['with_account'] >= 10 && $dormant / max($stats['with_account'], 1) >= 0.6) {
            $pct = (int) round($dormant / $stats['with_account'] * 100);
            $out[] = [
                'icon' => 'moon',
                'text' => "{$pct}% of portal accounts have not signed in for 90 days. Posting an opportunity or an appeal gives them a reason to come back.",
                'url'  => $canManage ? route('admin.alumni.opportunities.create') : route('admin.alumni.directory.index'),
                'cta'  => $canManage ? 'Post an opportunity' : 'Open directory',
            ];
        }

        $withIndustry = (int) $this->alumni->industryBreakdown(1000)->sum();
        if ($withIndustry / $total < 0.25) {
            $out[] = [
                'icon' => 'briefcase',
                'text' => 'Only '.(int) round($withIndustry / $total * 100).'% of alumni have said where they work. A short profile reminder would make the directory far more useful for mentoring and jobs.',
                'url'  => route('admin.alumni.analytics'),
                'cta'  => 'See analytics',
            ];
        }

        $top = $this->donations->givingByYear(null, 1)->first();
        if ($top && $top->total > 0) {
            $out[] = [
                'icon' => 'star',
                'text' => "The Class of {$top->graduation_year} gives the most ({$top->donors} donors). Featuring them on the next appeal can encourage other year groups.",
                'url'  => route('admin.alumni.year-groups.show', $top->graduation_year),
                'cta'  => 'Open year group',
            ];
        }

        return array_slice($out, 0, 4);
    }

    /** Latest events across the module, newest first. */
    private function activity(bool $canFinance): Collection
    {
        $events = collect();

        Alumni::confirmed()->latest()->limit(4)->get(['id', 'full_name', 'graduation_year', 'signup_source', 'created_at'])
            ->each(fn ($a) => $events->push([
                'at'    => $a->created_at,
                'type'  => 'joined',
                'title' => $a->full_name,
                'text'  => match ($a->signup_source) {
                    Alumni::SOURCE_GRADUATION => 'graduated, Class of '.$a->graduation_year,
                    Alumni::SOURCE_IMPORT => 'imported, Class of '.$a->graduation_year,
                    Alumni::SOURCE_SELF_SIGNUP => 'joined by sign-up, Class of '.$a->graduation_year,
                    default => 'added, Class of '.$a->graduation_year,
                },
                'url'   => route('admin.alumni.directory.show', $a->id),
            ]));

        Alumni::pending()->latest()->limit(3)->get(['id', 'full_name', 'graduation_year', 'created_at'])
            ->each(fn ($a) => $events->push([
                'at' => $a->created_at, 'type' => 'signup', 'title' => $a->full_name,
                'text' => 'asked to join, Class of '.$a->graduation_year,
                'url' => route('admin.alumni.signups.index'),
            ]));

        if ($canFinance) {
            AlumniDuePayment::successful()->with('alumni:id,full_name', 'due:id,title')->whereNotNull('paid_at')
                ->latest('paid_at')->limit(5)->get()
                ->each(fn ($p) => $events->push([
                    'at' => $p->paid_at, 'type' => 'dues', 'title' => $p->alumni?->full_name ?? 'An alumnus',
                    'text' => 'paid '.number_format((float) $p->amount, 2).' towards '.($p->due?->title ?? 'dues'),
                    'url' => $p->due ? route('admin.alumni.dues.show', $p->due) : route('admin.alumni.dues.index'),
                ]));

            AlumniDonation::successful()->with('alumni:id,full_name', 'project:id,title')->whereNotNull('paid_at')
                ->latest('paid_at')->limit(5)->get()
                ->each(fn ($d) => $events->push([
                    'at' => $d->paid_at, 'type' => 'gift',
                    'title' => $d->is_anonymous ? 'Anonymous donor' : ($d->alumni?->full_name ?? $d->donor_name ?? 'A donor'),
                    'text' => 'gave '.number_format((float) $d->amount, 2).' to '.($d->project?->title ?? 'an appeal'),
                    'url' => $d->project ? route('admin.alumni.fundraising.show', $d->project) : route('admin.alumni.fundraising.index'),
                ]));
        }

        AlumniCampaign::latest()->limit(3)->get(['id', 'audience', 'recipients', 'status', 'created_at'])
            ->each(fn ($c) => $events->push([
                'at' => $c->created_at, 'type' => 'sms', 'title' => 'SMS to '.$c->audience,
                'text' => number_format($c->recipients).' recipients · '.$c->status,
                'url' => route('admin.alumni.communication.index'),
            ]));

        return $events->filter(fn ($e) => $e['at'])->sortByDesc('at')->take(10)->values();
    }

    /** The module's areas, with a live count each, for the navigation grid. */
    private function modules(array $stats, bool $canManage, bool $canFinance, bool $canMessage): array
    {
        $m = [
            ['key' => 'directory', 'label' => 'Directory', 'url' => route('admin.alumni.directory.index'),
             'stat' => number_format($stats['total']).' alumni'],
            ['key' => 'years', 'label' => 'Year groups', 'url' => route('admin.alumni.year-groups.index'),
             'stat' => number_format($stats['cohorts']).' classes'],
            ['key' => 'association', 'label' => 'Association', 'url' => route('admin.alumni.association.index'),
             'stat' => AlumniOfficer::associationWide()->current()->count().' officers'],
        ];
        if ($canFinance) {
            $m[] = ['key' => 'dues', 'label' => 'Dues', 'url' => route('admin.alumni.dues.index'),
                'stat' => AlumniDue::active()->count().' active'];
            $m[] = ['key' => 'fundraising', 'label' => 'Fundraising', 'url' => route('admin.alumni.fundraising.index'),
                'stat' => AlumniProject::where('status', 'active')->count().' open appeals'];
        }
        if ($canManage) {
            $m[] = ['key' => 'mentorship', 'label' => 'Mentorship', 'url' => route('admin.alumni.mentorship.index'),
                'stat' => AlumniMentor::where('status', 'approved')->count().' mentors'];
            $m[] = ['key' => 'opportunities', 'label' => 'Opportunities', 'url' => route('admin.alumni.opportunities.index'),
                'stat' => AlumniOpportunity::live()->count().' live'];
        }
        if ($canMessage) {
            $m[] = ['key' => 'sms', 'label' => 'Communication', 'url' => route('admin.alumni.communication.index'),
                'stat' => AlumniCampaign::where('created_at', '>=', now()->subDays(30))->count().' sent in 30 days'];
        }
        $m[] = ['key' => 'analytics', 'label' => 'Analytics', 'url' => route('admin.alumni.analytics'), 'stat' => 'Reach, giving, careers'];
        if ($canManage) {
            $m[] = ['key' => 'import', 'label' => 'Import', 'url' => route('admin.alumni.import.index'), 'stat' => 'Excel or CSV'];
        }
        $m[] = ['key' => 'settings', 'label' => 'Settings', 'url' => route('admin.alumni.settings'), 'stat' => 'Payments, welcome SMS'];

        return $m;
    }
}
