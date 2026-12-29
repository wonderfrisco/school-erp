<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniOfficer;
use App\Services\AlumniDuesService;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Association officers and association settings (payment account, welcome SMS). */
class AssociationController extends Controller
{
    public function __construct(private AlumniDuesService $dues, private AlumniService $alumni) {}

    /** Posts every association is expected to fill; empty ones are shown as vacancies. */
    private const CORE_POSITIONS = ['President', 'Vice President', 'General Secretary', 'Treasurer', 'Financial Secretary', 'Organiser', 'Public Relations Officer'];

    public function index(): View
    {
        $this->authorize('view_alumni');
        $school = current_school();

        $officers = AlumniOfficer::associationWide()
            ->with('alumni:id,full_name,graduation_year,phone_number,email,profile_photo,status')->ordered()->get();
        [$current, $past] = $officers->partition(fn (AlumniOfficer $o) => $o->isCurrent());

        $filled = $current->pluck('position')->map(fn ($p) => mb_strtolower(trim($p)))->all();
        $vacant = array_values(array_filter(self::CORE_POSITIONS, fn ($p) => ! in_array(mb_strtolower($p), $filled, true)));

        // Year group leadership coverage.
        $years = Alumni::confirmed()->groupBy('graduation_year')->orderByDesc('graduation_year')
            ->select('graduation_year')->selectRaw('COUNT(*) as members')->pluck('members', 'graduation_year');
        $yearLeaders = AlumniOfficer::current()->whereNotNull('graduation_year')
            ->with('alumni:id,full_name,phone_number')->ordered()->get()->groupBy('graduation_year');
        $unled = $years->reject(fn ($m, $y) => $yearLeaders->has($y));

        $endingSoon = AlumniOfficer::current()->whereNotNull('ends_on')
            ->whereDate('ends_on', '<=', today()->addDays(60))
            ->with('alumni:id,full_name,graduation_year')->orderBy('ends_on')->limit(8)->get();

        return view('admin.alumni.association.index', [
            'current'        => $current->values(),
            'past'           => $past->sortByDesc(fn ($o) => $o->ends_on?->timestamp ?? 0)->values(),
            'vacant'         => $vacant,
            'years'          => $years,
            'yearLeaders'    => $yearLeaders,
            'unled'          => $unled,
            'endingSoon'     => $endingSoon,
            'associationName'=> $school->getSetting('alumni_association_name', ''),
            'subaccount'     => $this->dues->subaccount($school),
            'onlineEnabled'  => $this->dues->onlineEnabled($school),
            'welcomeSms'     => $this->alumni->welcomeSmsEnabled($school->id),
            'positions'      => config('school-erp.alumni.officer_positions', []),
        ]);
    }

    public function settings(): View
    {
        $this->authorize('view_alumni');
        $school = current_school();

        return view('admin.alumni.settings', [
            'associationName' => $school->getSetting('alumni_association_name', ''),
            'subaccount'      => $this->dues->subaccount($school),
            'onlineEnabled'   => $this->dues->onlineEnabled($school),
            'welcomeSms'      => $this->alumni->welcomeSmsEnabled($school->id),
            'smsPrice'        => app(\App\Services\AlumniCampaignService::class)->pricePerSms($school),
        ]);
    }

    public function storeOfficer(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $data = $request->validate([
            'index_number' => 'required|string|max:50',
            'position'     => 'required|string|max:60',
            'starts_on'    => 'nullable|date',
            'ends_on'      => 'nullable|date|after_or_equal:starts_on',
        ]);

        $alumni = Alumni::where('status', Alumni::STATUS_ACTIVE)->where('index_number', trim($data['index_number']))->first();
        if (! $alumni) {
            return back()->withInput()->withErrors(['index_number' => 'No active alumnus has that index number.']);
        }

        AlumniOfficer::create([
            'alumni_id'  => $alumni->id,
            'position'   => $data['position'],
            'starts_on'  => $data['starts_on'] ?? null,
            'ends_on'    => $data['ends_on'] ?? null,
            'sort_order' => AlumniOfficer::associationWide()->count(),
        ]);

        return back()->with('success', "{$alumni->full_name} added as {$data['position']}.");
    }

    /** Ends an officer's term today (kept for the record), or deletes it if it never started. */
    public function endOfficer(AlumniOfficer $officer): RedirectResponse
    {
        $this->authorize('manage_alumni');

        if ($officer->starts_on && $officer->starts_on->gte(today())) {
            $officer->delete();
        } else {
            $officer->update(['ends_on' => today()->subDay()]);
        }

        return back()->with('success', "{$officer->position} term ended.");
    }

    public function destroyOfficer(AlumniOfficer $officer): RedirectResponse
    {
        $this->authorize('manage_alumni');
        $officer->delete();

        return back()->with('success', 'Removed.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $school = current_school();

        if ($request->has('payment_account')) {
            $this->authorize('manage_alumni_finance');
            $data = $request->validate([
                'alumni_association_name'    => 'nullable|string|max:120',
                'alumni_paystack_subaccount' => ['nullable', 'string', 'max:40', 'regex:/^ACCT_[A-Za-z0-9]+$/'],
            ], ['alumni_paystack_subaccount.regex' => 'A Paystack subaccount code looks like ACCT_xxxxxxxx.']);

            $school->setSetting('alumni_association_name', trim((string) ($data['alumni_association_name'] ?? '')));
            $school->setSetting('alumni_paystack_subaccount', trim((string) ($data['alumni_paystack_subaccount'] ?? '')));

            return back()->with('success', 'Association payment account saved.');
        }

        $this->authorize('manage_alumni');
        $data = $request->validate(['alumni_sms_price' => 'nullable|numeric|min:0|max:5']);

        $school->setSetting('alumni_welcome_sms', $request->boolean('alumni_welcome_sms') ? 'true' : 'false');
        if ($request->filled('alumni_sms_price')) {
            $school->setSetting('alumni_sms_price', (string) round((float) $data['alumni_sms_price'], 4));
        }

        return back()->with('success', 'Alumni settings saved.');
    }
}
