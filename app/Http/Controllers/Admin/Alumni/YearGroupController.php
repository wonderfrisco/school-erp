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

        $years = Alumni::confirmed()
            ->groupBy('graduation_year')
            ->orderByDesc('graduation_year')
            ->select('graduation_year')
            ->selectRaw('COUNT(*) as members')
            ->selectRaw('SUM(CASE WHEN contact_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified')
            ->selectRaw('SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as with_account')
            ->get();

        $groups  = AlumniYearGroup::whereIn('graduation_year', $years->pluck('graduation_year'))->get()->keyBy('graduation_year');
        $leaders = AlumniOfficer::current()->whereNotNull('graduation_year')
            ->groupBy('graduation_year')->select('graduation_year', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'graduation_year');

        return view('admin.alumni.year-groups.index', compact('years', 'groups', 'leaders'));
    }

    public function show(string $year): View
    {
        $this->authorize('view_alumni');
        $this->assertYear($year);

        $group   = AlumniYearGroup::forYear($year);
        $members = Alumni::confirmed()->where('graduation_year', $year)->orderBy('full_name')
            ->paginate(50, ['id', 'full_name', 'index_number', 'phone_number', 'email', 'program', 'contact_verified_at', 'user_id', 'status']);
        $leaders = AlumniOfficer::forYear($year)->with('alumni:id,full_name,phone_number')->ordered()->get();

        $dues = AlumniDue::active()->appliesToYear($year)->orderByDesc('period_year')->get()
            ->map(function (AlumniDue $due) use ($year) {
                $row = $this->dues->report($due)['years']->firstWhere('year', $year);

                return ['due' => $due, 'row' => $row];
            });

        $choices = Alumni::where('status', Alumni::STATUS_ACTIVE)->where('graduation_year', $year)
            ->orderBy('full_name')->get(['id', 'full_name', 'index_number']);

        return view('admin.alumni.year-groups.show', compact('year', 'group', 'members', 'leaders', 'dues', 'choices'));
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
