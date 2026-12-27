<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\AlumniCampaign;
use App\Models\AlumniSmsOptOut;
use App\Services\AlumniCampaignService;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** SMS campaigns to alumni, with history, templates, cost estimate and the opt-out list. */
class CommunicationController extends Controller
{
    public function __construct(private AlumniService $alumni, private AlumniCampaignService $campaigns) {}

    public function index(Request $request): View
    {
        $this->authorize('send_alumni_messages');
        $school = current_school();

        return view('admin.alumni.communication.index', [
            'years'           => $this->alumni->years(),
            // Unique valid numbers per year group (opt-outs removed), for the live preview.
            'recipientCounts' => $this->alumni->recipientCountsByYear(),
            'selectedYear'    => (string) $request->query('year', ''),
            'templates'       => config('school-erp.alumni.sms_templates', []),
            'price'           => $this->campaigns->pricePerSms($school),
            'history'         => AlumniCampaign::with('sender:id,name')->latest()->limit(20)->get(),
            'optOuts'         => AlumniSmsOptOut::with('alumni:id,full_name,graduation_year')->latest()->limit(50)->get(),
            'optOutCount'     => AlumniSmsOptOut::count(),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $data = $request->validate([
            'message' => 'required|string|min:5|max:480',
            'year'    => 'nullable|integer',
        ]);

        $year   = isset($data['year']) ? (string) $data['year'] : null;
        $phones = $this->alumni->smsRecipients($year);

        if ($phones === []) {
            return back()->withInput()->with('error', 'No alumni with a valid phone number match that selection.');
        }

        $campaign = $this->campaigns->send(current_school(), $phones, trim($data['message']), $year ? "Class of {$year}" : 'All alumni', $request->user());

        return redirect()->route('admin.alumni.communication.index')
            ->with('success', 'SMS to '.number_format($campaign->recipients).' unique number(s) is being sent in the background. Estimated cost: '
                .school_currency().' '.number_format((float) $campaign->estimated_cost, 2).'.');
    }

    public function storeOptOut(Request $request): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $data = $request->validate(['phone' => 'required|string|max:20']);

        if (! $this->campaigns->optOut((int) current_school_id(), $data['phone'], 'staff')) {
            return back()->withErrors(['phone' => 'That is not a valid Ghana phone number.']);
        }

        return back()->with('success', 'Number added to the opt-out list. It will not get alumni bulk SMS.');
    }

    public function destroyOptOut(AlumniSmsOptOut $optOut): RedirectResponse
    {
        $this->authorize('send_alumni_messages');

        $optOut->delete();

        return back()->with('success', 'Number removed from the opt-out list.');
    }
}
