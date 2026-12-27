<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniProject;
use App\Models\School;
use App\Services\AlumniDonationService;
use App\Services\AssociationPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GivingController extends Controller
{
    public function __construct(private AlumniDonationService $donations, private AssociationPaymentService $payments) {}

    public function index(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);

        return view('alumni.giving.index', [
            'school'   => $school,
            'alumni'   => $alumni,
            'projects' => $this->donations->withRaised(AlumniProject::published())
                              ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")->latest()->get(),
            'mine'     => AlumniDonation::successful()->where('alumni_id', $alumni->id)
                              ->with('project:id,title')->latest('paid_at')->get(),
        ]);
    }

    public function show(Request $request, School $school, AlumniProject $project): View
    {
        abort_if($project->status === 'draft', 404);

        $project = $this->donations->withRaised(AlumniProject::whereKey($project->id))->firstOrFail();

        return view('alumni.giving.show', [
            'school'        => $school,
            'alumni'        => $this->alumni($request),
            'project'       => $project,
            'wall'          => $project->show_donor_wall ? $this->donations->wall($project) : collect(),
            'donorCount'    => $this->donations->totals($project)['donors'],
            'onlineEnabled' => $this->payments->onlineEnabled($school),
            'min'           => (float) config('school-erp.alumni.donation_min', 1),
        ]);
    }

    public function donate(Request $request, School $school, AlumniProject $project): RedirectResponse
    {
        abort_if($project->status === 'draft', 404);

        $data = $request->validate([
            'amount'       => 'required|numeric|min:'.config('school-erp.alumni.donation_min', 1).'|max:'.config('school-erp.alumni.donation_max', 100000),
            'is_anonymous' => 'nullable|boolean',
            'message'      => 'nullable|string|max:255',
        ]);

        $result = $this->donations->initiate(
            $school, $this->alumni($request), $project, (float) $data['amount'],
            $request->boolean('is_anonymous'), $data['message'] ?? null,
            route('alumni.giving.callback', $school->slug)
        );

        return $result['url']
            ? redirect()->away($result['url'])
            : back()->withInput()->withErrors(['payment' => $result['error']]);
    }

    /** Paystack return. Paid status is asked of Paystack, never taken from the URL. */
    public function callback(Request $request, School $school): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?? $request->query('trxref') ?? '');
        $donation  = $reference !== '' ? AlumniDonation::where('reference', $reference)->first() : null;

        if (! $donation) {
            return redirect()->route('alumni.giving', $school->slug)->withErrors(['payment' => 'Donation not found.']);
        }

        $back = redirect()->route('alumni.giving.show', [$school->slug, $donation->alumni_project_id]);

        return match ($this->donations->settle($donation)) {
            'paid'    => $back->with('success', 'Thank you for your gift of '.school_currency().' '.number_format((float) $donation->amount, 2).'!'),
            'pending' => $back->with('info', 'We are confirming your donation with Paystack. It will show here shortly.'),
            default   => $back->withErrors(['payment' => 'The donation was not completed. You have not been charged.']),
        };
    }

    public function receipt(Request $request, School $school, AlumniDonation $donation): View
    {
        $alumni = $this->alumni($request);
        abort_unless($donation->alumni_id === $alumni->id && $donation->status === 'success', 404);

        return view('alumni.giving.receipt', [
            'school'      => $school,
            'alumni'      => $alumni,
            'donation'    => $donation->load('project'),
            'association' => $school->getSetting('alumni_association_name', '') ?: 'Old Students Association',
        ]);
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }
}
