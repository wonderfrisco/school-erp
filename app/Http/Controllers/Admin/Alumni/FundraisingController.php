<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniProject;
use App\Services\AlumniDonationService;
use App\Services\AssociationPaymentService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FundraisingController extends Controller
{
    public function __construct(private AlumniDonationService $donations, private AssociationPaymentService $payments) {}

    public function index(): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.index', [
            'projects'      => $this->donations->withRaised(AlumniProject::query())
                                   ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
                                   ->latest()->get(),
            'totals'        => $this->donations->totals(),
            'byYear'        => $this->donations->givingByYear(null, 10),
            'onlineEnabled' => $this->payments->onlineEnabled(current_school()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.form', ['project' => new AlumniProject(['status' => 'draft', 'show_donor_wall' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $project = AlumniProject::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.alumni.fundraising.show', $project)->with('success', "{$project->title} created.");
    }

    public function show(AlumniProject $project): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.show', [
            'project'   => $project,
            'totals'    => $this->donations->totals($project),
            'byYear'    => $this->donations->givingByYear($project),
            'donations' => $project->donations()->successful()
                               ->with(['alumni:id,full_name,graduation_year', 'recorder:id,name'])
                               ->latest('paid_at')->paginate(30),
            'methods'   => collect(AlumniDonation::METHODS)->except('online'),
        ]);
    }

    public function edit(AlumniProject $project): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.form', compact('project'));
    }

    public function update(Request $request, AlumniProject $project): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $project->update($this->validated($request));

        return redirect()->route('admin.alumni.fundraising.show', $project)->with('success', 'Project updated.');
    }

    public function destroy(AlumniProject $project): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        if ($project->donations()->successful()->exists()) {
            return back()->withErrors(['project' => 'This project has donations, so it cannot be deleted. Close it instead.']);
        }

        $project->delete();

        return redirect()->route('admin.alumni.fundraising.index')->with('success', 'Project deleted.');
    }

    /** A donation handed to the executives — from an alumnus on record or anyone else. */
    public function recordDonation(Request $request, AlumniProject $project): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $data = $request->validate([
            'index_number' => 'nullable|string|max:50',
            'donor_name'   => 'nullable|string|max:150',
            'donor_phone'  => 'nullable|string|max:20',
            'amount'       => 'required|numeric|min:0.01|max:10000000',
            'method'       => ['required', Rule::in(array_keys(collect(AlumniDonation::METHODS)->except('online')->all()))],
            'is_anonymous' => 'nullable|boolean',
            'note'         => 'nullable|string|max:255',
        ]);

        $alumni = null;
        if (filled($data['index_number'] ?? null)) {
            $alumni = Alumni::confirmed()->where('index_number', trim($data['index_number']))->first();
            if (! $alumni) {
                throw ValidationException::withMessages(['index_number' => 'No alumnus has that index number. Leave it blank and type the donor\'s name instead.']);
            }
        } elseif (! filled($data['donor_name'] ?? null)) {
            throw ValidationException::withMessages(['donor_name' => 'Enter an alumnus index number or the donor\'s name.']);
        }

        $donation = $this->donations->recordOffline(
            $project, $alumni, $data['donor_name'] ?? null, $data['donor_phone'] ?? null,
            (float) $data['amount'], $data['method'], $request->boolean('is_anonymous'), $data['note'] ?? null, $request->user()
        );

        try {
            app(AuditService::class)->log('alumni.donation_recorded', $donation, null, [
                'project' => $project->title, 'donor' => $donation->donorLabel(), 'amount' => $donation->amount, 'method' => $donation->method,
            ], "Recorded donation of {$donation->amount} to {$project->title}");
        } catch (\Throwable $e) {}

        return back()->with('success', "Donation recorded from {$donation->donorLabel()}. Receipt {$donation->receipt_number}.");
    }

    public function exportDonations(AlumniProject $project): StreamedResponse
    {
        $this->authorize('manage_alumni_finance');

        try {
            app(AuditService::class)->log('alumni.donations_exported', $project, null, [], "Exported donations for {$project->title}");
        } catch (\Throwable $e) {}

        return response()->streamDownload(function () use ($project) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Receipt', 'Donor', 'Year group', 'Phone', 'Amount', 'Method', 'Anonymous on wall', 'Message', 'Note']);
            $project->donations()->successful()->with('alumni:id,full_name,graduation_year,phone_number')->orderBy('paid_at')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $d) {
                        fputcsv($out, [
                            $d->paid_at?->format('Y-m-d H:i'), $d->receipt_number, $d->donorLabel(), $d->alumni?->graduation_year,
                            $d->alumni?->phone_number ?? $d->donor_phone, number_format((float) $d->amount, 2, '.', ''),
                            $d->methodLabel(), $d->is_anonymous ? 'Yes' : 'No', $d->message, $d->note,
                        ]);
                    }
                });
            fclose($out);
        }, 'donations-'.str($project->title)->slug().'.csv', ['Content-Type' => 'text/csv']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'         => 'required|string|max:150',
            'summary'       => 'nullable|string|max:300',
            'description'   => 'nullable|string|max:10000',
            'target_amount' => 'required|numeric|min:1|max:100000000',
            'starts_on'     => 'nullable|date',
            'ends_on'       => 'nullable|date|after_or_equal:starts_on',
            'status'        => ['required', Rule::in(array_keys(AlumniProject::STATUSES))],
        ]);
        $data['show_donor_wall'] = $request->boolean('show_donor_wall');
        $data['show_amounts']    = $request->boolean('show_amounts');

        return $data;
    }
}
