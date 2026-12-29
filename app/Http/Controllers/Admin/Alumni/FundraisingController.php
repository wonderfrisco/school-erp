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

        $projects = $this->donations->withRaised(AlumniProject::query())
            ->withCount(['donations as gifts_count' => fn ($q) => $q->where('status', 'success')])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
            ->latest()->get();

        $active = $projects->where('status', 'active');

        return view('admin.alumni.fundraising.index', [
            'projects'      => $projects,
            'totals'        => $this->donations->totals(),
            'byYear'        => $this->donations->givingByYear(null, 8),
            'months'        => $this->monthly(),
            'methodMix'     => $this->methodMix(),
            'recent'        => AlumniDonation::successful()->with(['alumni:id,full_name,graduation_year', 'project:id,title'])
                                   ->latest('paid_at')->limit(8)->get(),
            'topDonors'     => $this->topDonors(),
            'openTarget'    => (float) $active->sum('target_amount'),
            'openRaised'    => (float) $active->sum(fn ($p) => $p->raised()),
            'onlineEnabled' => $this->payments->onlineEnabled(current_school()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.form', ['project' => new AlumniProject(['status' => 'draft', 'show_donor_wall' => true]), 'raised' => 0.0]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $project = AlumniProject::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.alumni.fundraising.show', $project)->with('success', "{$project->title} created.");
    }

    public function show(Request $request, AlumniProject $project): View
    {
        $this->authorize('manage_alumni_finance');

        $q = trim((string) $request->query('q', ''));
        $totals = $this->donations->totals($project);

        $donations = $project->donations()->successful()
            ->with(['alumni:id,full_name,graduation_year,profile_photo', 'recorder:id,name'])
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('donor_name', 'like', "%{$q}%")
                ->orWhere('receipt_number', 'like', "%{$q}%")
                ->orWhereHas('alumni', fn ($a) => $a->where('full_name', 'like', "%{$q}%")->orWhere('index_number', 'like', "%{$q}%"))))
            ->latest('paid_at')->paginate(30)->withQueryString();

        $remaining = max(0, (float) $project->target_amount - $totals['raised']);
        $daysLeft  = $project->ends_on && $project->ends_on->gte(today()) ? (int) today()->diffInDays($project->ends_on) + 1 : null;

        return view('admin.alumni.fundraising.show', [
            'project'    => $project,
            'totals'     => $totals,
            'byYear'     => $this->donations->givingByYear($project),
            'donations'  => $donations,
            'q'          => $q,
            'months'     => $this->monthly($project),
            'methodMix'  => $this->methodMix($project),
            'topGifts'   => $project->donations()->successful()->with('alumni:id,full_name,graduation_year')->orderByDesc('amount')->limit(5)->get(),
            'last30'     => round((float) $project->donations()->successful()->where('paid_at', '>=', now()->subDays(30))->sum('amount'), 2),
            'remaining'  => $remaining,
            'daysLeft'   => $daysLeft,
            'perDay'     => $daysLeft && $remaining > 0 ? round($remaining / $daysLeft, 2) : null,
            'methods'    => collect(AlumniDonation::METHODS)->except('online'),
        ]);
    }

    public function edit(AlumniProject $project): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.fundraising.form', ['project' => $project, 'raised' => $project->raised()]);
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

    /** Six months of successful gifts, grouped in PHP so it works on any database. */
    private function monthly(?AlumniProject $project = null): \Illuminate\Support\Collection
    {
        $since = now()->startOfMonth()->subMonths(5);
        $rows  = AlumniDonation::successful()->where('paid_at', '>=', $since)
            ->when($project, fn ($q) => $q->where('alumni_project_id', $project->id))
            ->get(['amount', 'paid_at']);

        return collect(range(5, 0))->map(function ($ago) use ($rows) {
            $m  = now()->startOfMonth()->subMonths($ago);
            $in = $rows->filter(fn ($d) => $d->paid_at && $d->paid_at->isSameMonth($m));

            return ['label' => $m->format('M'), 'full' => $m->format('F Y'), 'total' => round((float) $in->sum('amount'), 2), 'count' => $in->count()];
        });
    }

    private function methodMix(?AlumniProject $project = null): \Illuminate\Support\Collection
    {
        return AlumniDonation::successful()
            ->when($project, fn ($q) => $q->where('alumni_project_id', $project->id))
            ->groupBy('method')->selectRaw('method, SUM(amount) as total, COUNT(*) as n')->get()
            ->map(fn ($r) => ['label' => AlumniDonation::METHODS[$r->method] ?? ucfirst($r->method), 'total' => (float) $r->total, 'n' => (int) $r->n])
            ->sortByDesc('total')->values();
    }

    /** Biggest alumni givers across all projects. */
    private function topDonors(): \Illuminate\Support\Collection
    {
        $rows = AlumniDonation::successful()->whereNotNull('alumni_id')
            ->groupBy('alumni_id')->selectRaw('alumni_id, SUM(amount) as total, COUNT(*) as gifts')
            ->orderByDesc('total')->limit(5)->get();
        $people = Alumni::whereIn('id', $rows->pluck('alumni_id'))->get(['id', 'full_name', 'graduation_year'])->keyBy('id');

        return $rows->map(fn ($r) => (object) ['alumni' => $people->get($r->alumni_id), 'total' => (float) $r->total, 'gifts' => (int) $r->gifts])
            ->filter(fn ($r) => $r->alumni)->values();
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
