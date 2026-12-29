<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDue;
use App\Models\AlumniOfficer;
use App\Models\AlumniYearGroup;
use App\Services\AlumniDuesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** One page per graduation year: leaders, WhatsApp link, members, dues. */
class YearGroupController extends Controller
{
    public function __construct(private AlumniDuesService $dues) {}

    public function index(): View
    {
        $this->authorize('view_alumni');

        $since = now()->subDays(90);
        $years = Alumni::confirmed()
            ->groupBy('graduation_year')
            ->orderByDesc('graduation_year')
            ->select('graduation_year')
            ->selectRaw('COUNT(*) as members')
            ->selectRaw('SUM(CASE WHEN contact_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified')
            ->selectRaw("SUM(CASE WHEN phone_number IS NOT NULL AND phone_number <> '' THEN 1 ELSE 0 END) as with_phone")
            ->selectRaw('SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as with_account')
            ->selectRaw('SUM(CASE WHEN last_login_at >= ? THEN 1 ELSE 0 END) as active', [$since])
            ->get();

        $groups = AlumniYearGroup::whereIn('graduation_year', $years->pluck('graduation_year'))->get()->keyBy('graduation_year');

        // Current leaders per year, with the first leader's name for the card.
        $leaders = AlumniOfficer::current()->whereNotNull('graduation_year')
            ->with('alumni:id,full_name')->ordered()->get(['id', 'alumni_id', 'graduation_year', 'position', 'sort_order'])
            ->groupBy('graduation_year');

        $rows = $years->map(function ($y) use ($groups, $leaders) {
            $g     = $groups->get($y->graduation_year);
            $lead  = $leaders->get($y->graduation_year, collect());
            $reach = $y->members ? (int) round($y->verified / $y->members * 100) : 0;
            $flags = array_values(array_filter([
                $lead->isEmpty() ? 'no_leader' : null,
                blank($g?->whatsapp_link) ? 'no_whatsapp' : null,
                $y->members >= 5 && $reach < 40 ? 'low_reach' : null,
            ]));

            return (object) [
                'year'         => (string) $y->graduation_year,
                'name'         => $g?->name,
                'whatsapp'     => filled($g?->whatsapp_link),
                'members'      => (int) $y->members,
                'verified'     => (int) $y->verified,
                'phone_only'   => max(0, (int) $y->with_phone - (int) $y->verified),
                'no_phone'     => max(0, (int) $y->members - max((int) $y->with_phone, (int) $y->verified)),
                'with_account' => (int) $y->with_account,
                'active'       => (int) $y->active,
                'reach'        => $reach,
                'leaders'      => $lead->count(),
                'leader'       => $lead->first()?->alumni?->full_name,
                'leader_role'  => $lead->first()?->position,
                'flags'        => $flags,
            ];
        });

        $summary = [
            'groups'    => $rows->count(),
            'members'   => $rows->sum('members'),
            'reach'     => $rows->sum('members') ? (int) round($rows->sum('verified') / $rows->sum('members') * 100) : 0,
            'whatsapp'  => $rows->where('whatsapp', true)->count(),
            'led'       => $rows->where('leaders', '>', 0)->count(),
            'active'    => $rows->sum('active'),
            'largest'   => $rows->sortByDesc('members')->first(),
            'best'      => $rows->where('members', '>=', 5)->sortByDesc('reach')->first(),
        ];
        $flagCounts = [
            'no_leader'   => $rows->filter(fn ($r) => in_array('no_leader', $r->flags, true))->count(),
            'no_whatsapp' => $rows->filter(fn ($r) => in_array('no_whatsapp', $r->flags, true))->count(),
            'low_reach'   => $rows->filter(fn ($r) => in_array('low_reach', $r->flags, true))->count(),
        ];

        return view('admin.alumni.year-groups.index', compact('rows', 'summary', 'flagCounts'));
    }

    public function show(Request $request, string $year): View
    {
        $this->authorize('view_alumni');
        $this->assertYear($year);

        $group = AlumniYearGroup::forYear($year);
        $base  = fn () => Alumni::confirmed()->where('graduation_year', $year);

        $stats = $base()
            ->selectRaw('COUNT(*) as members')
            ->selectRaw('SUM(CASE WHEN contact_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified')
            ->selectRaw("SUM(CASE WHEN phone_number IS NOT NULL AND phone_number <> '' THEN 1 ELSE 0 END) as with_phone")
            ->selectRaw("SUM(CASE WHEN email IS NOT NULL AND email <> '' THEN 1 ELSE 0 END) as with_email")
            ->selectRaw('SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as with_account')
            ->selectRaw('SUM(CASE WHEN last_login_at >= ? THEN 1 ELSE 0 END) as active', [now()->subDays(90)])
            ->first();
        $stats = array_map('intval', $stats?->only(['members', 'verified', 'with_phone', 'with_email', 'with_account', 'active']) ?? []);
        $stats += ['members' => 0, 'verified' => 0, 'with_phone' => 0, 'with_email' => 0, 'with_account' => 0, 'active' => 0];

        $programmes = $base()->selectRaw("COALESCE(NULLIF(program, ''), 'Not recorded') as label, COUNT(*) as total")
            ->groupBy('label')->orderByDesc('total')->limit(6)->pluck('total', 'label');

        $q     = trim((string) $request->query('q', ''));
        $reach = (string) $request->query('reach', '');
        $members = $base()
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('full_name', 'like', "%{$q}%")
                ->orWhere('index_number', 'like', "%{$q}%")->orWhere('phone_number', 'like', "%{$q}%")))
            ->when($reach === 'confirmed', fn ($w) => $w->whereNotNull('contact_verified_at'))
            ->when($reach === 'unconfirmed', fn ($w) => $w->whereNull('contact_verified_at')->whereNotNull('phone_number')->where('phone_number', '<>', ''))
            ->when($reach === 'no_phone', fn ($w) => $w->where(fn ($s) => $s->whereNull('phone_number')->orWhere('phone_number', '')))
            ->when($reach === 'portal', fn ($w) => $w->whereNotNull('user_id'))
            ->orderBy('full_name')
            ->paginate(50, ['id', 'full_name', 'index_number', 'phone_number', 'email', 'program', 'profile_photo',
                'contact_verified_at', 'user_id', 'last_login_at', 'status'])
            ->withQueryString();

        $leaders = AlumniOfficer::forYear($year)->with('alumni:id,full_name,phone_number')->ordered()->get();

        $dues = AlumniDue::active()->appliesToYear($year)->orderByDesc('period_year')->get()
            ->map(function (AlumniDue $due) use ($year) {
                $row = $this->dues->report($due)['years']->firstWhere('year', $year);

                return ['due' => $due, 'row' => $row];
            });

        $choices = Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $year)
            ->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        $checks = [
            'A current year group leader'      => $leaders->contains(fn ($l) => $l->isCurrent()),
            'WhatsApp group link'              => filled($group->whatsapp_link),
            'A short description'              => filled($group->description),
            'Half the class phone-confirmed'   => $stats['members'] > 0 && $stats['verified'] * 2 >= $stats['members'],
        ];

        $neighbours = Alumni::confirmed()->whereIn('graduation_year', [(string) ($year - 1), (string) ($year + 1)])
            ->distinct()->pluck('graduation_year')->map(fn ($y) => (string) $y)->all();

        return view('admin.alumni.year-groups.show', compact(
            'year', 'group', 'members', 'leaders', 'dues', 'choices', 'stats', 'programmes', 'checks', 'q', 'reach', 'neighbours'
        ));
    }

    public function update(Request $request, string $year): RedirectResponse
    {
        $this->authorize('manage_alumni');
        $this->assertYear($year);

        $data = $request->validate([
            'name'          => 'nullable|string|max:100',
            'whatsapp_link' => ['nullable', 'url', 'max:255', 'regex:#^https://(chat\.whatsapp\.com|wa\.me|whatsapp\.com)/#i'],
            'description'   => 'nullable|string|max:2000',
        ], ['whatsapp_link.regex' => 'Use a WhatsApp group invite link (https://chat.whatsapp.com/…).']);

        AlumniYearGroup::forYear($year)->fill($data)->save();

        return back()->with('success', "Class of {$year} details saved.");
    }

    public function storeLeader(Request $request, string $year): RedirectResponse
    {
        $this->authorize('manage_alumni');
        $this->assertYear($year);

        $data = $request->validate([
            'alumni_id' => 'required|integer',
            'position'  => 'required|string|max:60',
            'starts_on' => 'nullable|date',
            'ends_on'   => 'nullable|date|after_or_equal:starts_on',
        ]);

        $alumni = Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $year)->findOrFail($data['alumni_id']);

        AlumniOfficer::create([
            'alumni_id'       => $alumni->id,
            'position'        => $data['position'],
            'graduation_year' => $year,
            'starts_on'       => $data['starts_on'] ?? null,
            'ends_on'         => $data['ends_on'] ?? null,
            'sort_order'      => AlumniOfficer::forYear($year)->count(),
        ]);

        return back()->with('success', "{$alumni->full_name} added as {$data['position']}.");
    }

    private function assertYear(string $year): void
    {
        abort_unless(preg_match('/^\d{4}$/', $year) === 1, 404);
    }
}
