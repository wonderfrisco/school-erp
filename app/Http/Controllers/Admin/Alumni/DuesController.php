<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Services\AlumniCampaignService;
use App\Services\AlumniDuesService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DuesController extends Controller
{
    public function __construct(private AlumniDuesService $dues) {}

    public function index(): View
    {
        $this->authorize('manage_alumni_finance');

        $dues = AlumniDue::orderByDesc('is_active')->orderByDesc('period_year')->orderByDesc('id')->get()
            ->map(fn (AlumniDue $due) => ['due' => $due, 'totals' => $this->dues->report($due)['totals']]);

        return view('admin.alumni.dues.index', [
            'dues'          => $dues,
            'onlineEnabled' => $this->dues->onlineEnabled(current_school()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.dues.form', ['due' => new AlumniDue(['period_year' => now()->year, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $due = AlumniDue::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.alumni.dues.show', $due)->with('success', "{$due->title} created.");
    }

    public function show(Request $request, AlumniDue $due): View
    {
        $this->authorize('manage_alumni_finance');

        $year   = $request->query('year');
        $year   = is_string($year) && preg_match('/^\d{4}$/', $year) ? $year : null;
        $report = $this->dues->report($due);

        return view('admin.alumni.dues.show', [
            'due'      => $due,
            'report'   => $report,
            'year'     => $year,
            'owing'    => $this->dues->owingQuery($due, $year)->orderByDesc('graduation_year')->orderBy('full_name')
                            ->paginate(50, ['id', 'full_name', 'index_number', 'graduation_year', 'phone_number'])->withQueryString(),
            'payments' => AlumniDuePayment::successful()->where('alumni_due_id', $due->id)
                            ->with(['alumni:id,full_name,graduation_year', 'recorder:id,name'])
                            ->latest('paid_at')->limit(20)->get(),
            'methods'  => collect(AlumniDuePayment::METHODS)->except('online'),
        ]);
    }

    public function edit(AlumniDue $due): View
    {
        $this->authorize('manage_alumni_finance');

        return view('admin.alumni.dues.form', compact('due'));
    }

    public function update(Request $request, AlumniDue $due): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $data = $this->validated($request);
        if ($due->payments()->successful()->exists() && (float) $data['amount'] !== (float) $due->amount) {
            return back()->withInput()->withErrors(['amount' => 'The amount cannot change once payments have been made. Create a new dues charge instead.']);
        }

        $due->update($data);

        return redirect()->route('admin.alumni.dues.show', $due)->with('success', 'Dues updated.');
    }

    public function destroy(AlumniDue $due): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        if ($due->payments()->successful()->exists()) {
            return back()->withErrors(['due' => 'This dues charge has payments, so it cannot be deleted. Close it instead.']);
        }

        $due->delete();

        return redirect()->route('admin.alumni.dues.index')->with('success', 'Dues deleted.');
    }

    /** Payment handed to an executive in cash, by bank transfer or direct MoMo. */
    public function recordPayment(Request $request, AlumniDue $due): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');

        $data = $request->validate([
            'index_number' => 'required|string|max:50',
            'amount'       => 'required|numeric|min:0.01|max:1000000',
            'method'       => ['required', Rule::in(array_keys(collect(AlumniDuePayment::METHODS)->except('online')->all()))],
            'note'         => 'nullable|string|max:255',
        ]);

        $alumni = Alumni::where('status', Alumni::STATUS_ACTIVE)->where('index_number', trim($data['index_number']))->first();
        if (! $alumni || ! $due->appliesTo($alumni)) {
            return back()->withInput()->withErrors(['index_number' => 'No active alumnus with that index number owes these dues.']);
        }

        $balance = $this->dues->balance($due, $alumni);
        if ((float) $data['amount'] > $balance + 0.005) {
            return back()->withInput()->withErrors(['amount' => 'That is more than the '.school_currency().' '.number_format($balance, 2)." {$alumni->full_name} still owes."]);
        }

        $payment = $this->dues->recordOffline($due, $alumni, (float) $data['amount'], $data['method'], $data['note'] ?? null, $request->user());

        try {
            app(AuditService::class)->log('alumni.dues_payment_recorded', $payment, null, [
                'alumni' => $alumni->full_name, 'amount' => $payment->amount, 'method' => $payment->method, 'due' => $due->title,
            ], "Recorded alumni dues payment of {$payment->amount} for {$alumni->full_name}");
        } catch (\Throwable $e) {}

        return back()->with('success', "Payment recorded for {$alumni->full_name}. Receipt {$payment->receipt_number}.");
    }

    public function exportOwing(Request $request, AlumniDue $due): StreamedResponse
    {
        $this->authorize('manage_alumni_finance');

        $year = $request->query('year');
        $year = is_string($year) && preg_match('/^\d{4}$/', $year) ? $year : null;

        try {
            app(AuditService::class)->log('alumni.dues_owing_exported', $due, null, ['year' => $year], "Exported alumni owing list for {$due->title}");
        } catch (\Throwable $e) {}

        $name = 'owing-'.str($due->title)->slug().($year ? "-{$year}" : '').'.csv';

        return response()->streamDownload(function () use ($due, $year) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Index number', 'Year', 'Phone', 'Paid', 'Balance']);
            $this->dues->owingQuery($due, $year)->orderByDesc('graduation_year')->orderBy('full_name')
                ->chunk(500, function ($rows) use ($out, $due) {
                    foreach ($rows as $a) {
                        $paid = round((float) $a->paid, 2);
                        fputcsv($out, [$a->full_name, $a->index_number, $a->graduation_year, $a->phone_number,
                            number_format($paid, 2, '.', ''), number_format((float) $due->amount - $paid, 2, '.', '')]);
                    }
                });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    /** SMS reminder to everyone (or one year group) who still owes. */
    public function remind(Request $request, AlumniDue $due): RedirectResponse
    {
        $this->authorize('manage_alumni_finance');
        $this->authorize('send_alumni_messages');

        $data = $request->validate([
            'year'    => ['nullable', 'regex:/^\d{4}$/'],
            'message' => 'required|string|max:480',
        ]);

        $phones = $this->dues->owingPhones($due, $data['year'] ?? null);
        if ($phones === []) {
            return back()->withErrors(['message' => 'Nobody who owes has a phone number on record.']);
        }

        app(AlumniCampaignService::class)->send(current_school(), $phones, $data['message'],
            'Owing '.$due->title.(!empty($data['year']) ? " — Class of {$data['year']}" : ''), $request->user());

        return back()->with('success', 'Reminder queued for '.count($phones).' '.str('number')->plural(count($phones)).'.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'       => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'amount'      => 'required|numeric|min:1|max:1000000',
            'period_year' => 'required|integer|min:1950|max:2100',
            'due_date'    => 'nullable|date',
            'from_year'   => ['nullable', 'regex:/^\d{4}$/'],
            'to_year'     => ['nullable', 'regex:/^\d{4}$/'],
        ]);
        if (!empty($data['from_year']) && !empty($data['to_year']) && $data['to_year'] < $data['from_year']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to_year' => 'The last year cannot be before the first year.']);
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
