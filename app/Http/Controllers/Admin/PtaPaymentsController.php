<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PtaAccess;
use App\Http\Controllers\Controller;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaInstalmentPlan;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\User;
use App\Services\CsvExportService;
use App\Services\PtaBillingService;
use App\Services\PtaInstalmentService;
use App\Services\PtaPaymentLedger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Taking PTA money at the office (receipts, reversing a mistake), instalment
 * plans, and the money log. Open to PTA managers and treasurers
 * (collect_pta_dues); a treasurer can reverse only their own payment of the day.
 */
class PtaPaymentsController extends Controller
{
    use PtaAccess;

    public function __construct(private PtaPaymentLedger $ledger)
    {
        $this->requirePtaAccess();
    }

    /** A payment at the office on a bill (the rest goes on the parent's other bills, oldest first). */
    public function store(Request $request, PtaDue $due)
    {
        $this->requireCollectPta();
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'method' => 'nullable|in:'.implode(',', array_keys(PtaPaymentLedger::OFFICE_METHODS)),
            'note' => 'nullable|string|max:150',
        ]);
        $member = $due->member()->with('user:id,name,phone')->firstOrFail();
        $payment = $this->ledger->takeOffice($member, (float) $data['amount'], $data['method'] ?? 'cash', $data['note'] ?? null, $due);

        return back()->with('success', 'Payment recorded, receipt '.$payment->receipt_number.'.'
            .(current_school()->ptaOption('text_receipts') && $member->user?->phone ? ' The parent gets it by SMS.' : ''))
            ->with('pta_receipt', route('admin.pta.payments.receipt', $payment));
    }

    public function receipt(PtaDuePayment $payment, PtaBillingService $billing): View
    {
        $this->requireCollectPta();

        return view('pta.receipt', $billing->receipt($payment) + ['back' => url()->previous()]);
    }

    public function reverse(Request $request, PtaDuePayment $payment)
    {
        abort_unless($this->ledger->canReverse(auth()->user(), $payment), 403);
        $data = $request->validate(['reason' => 'required|string|max:150']);
        $this->ledger->reverse($payment, $data['reason']);

        return back()->with('success', 'Receipt '.$payment->receipt_number.' reversed. The money is off the parent’s bills.'
            .($payment->isOnline() ? ' Refund the parent through Paystack if the money should go back.' : ''));
    }

    // ── Payments list ───────────────────────────────────────────────────────

    /** Every payment, office and online, newest first, with receipts and reversals. */
    public function index(Request $request): View
    {
        $this->requireCollectPta();
        $f = $this->paymentFilters($request);
        $payments = $this->paymentsQuery($f)->with(['member.user:id,name,phone', 'recorder:id,name', 'reverser:id,name'])
            ->orderByDesc('paid_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $totals = $this->paymentsQuery($f)->selectRaw("COUNT(*) as n, SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total")->first();

        return view('admin.pta.payments', ['payments' => $payments, 'f' => $f, 'totals' => $totals,
            'takers' => User::whereIn('id', PtaDuePayment::whereNotNull('recorded_by')->distinct()->pluck('recorded_by'))->orderBy('name')->get(['id', 'name'])]);
    }

    private function paymentFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'how' => in_array($request->query('how'), ['office', 'online', 'reversed'], true) ? $request->query('how') : null,
            'by' => $request->integer('by') ?: null,
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];
    }

    private function paymentsQuery(array $f): Builder
    {
        return PtaDuePayment::query()->whereIn('status', $f['how'] === 'reversed' ? ['reversed'] : ['success', 'reversed'])
            ->when($f['how'] === 'office', fn ($q) => $q->where('gateway', 'office'))
            ->when($f['how'] === 'online', fn ($q) => $q->where('gateway', '!=', 'office'))
            ->when($f['by'], fn ($q) => $q->where('recorded_by', $f['by']))
            ->when($f['from'], fn ($q) => $q->where('paid_at', '>=', $f['from']->copy()->startOfDay()))
            ->when($f['to'], fn ($q) => $q->where('paid_at', '<=', $f['to']->copy()->endOfDay()))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('receipt_number', 'like', '%'.$f['q'].'%')
                ->orWhereHas('member.user', fn ($u) => $u->where('name', 'like', '%'.$f['q'].'%')->orWhere('phone', 'like', '%'.$f['q'].'%'))));
    }

    public function export(Request $request)
    {
        $this->requireCollectPta();
        $rows = $this->paymentsQuery($this->paymentFilters($request))->with(['member.user:id,name,phone', 'recorder:id,name'])->orderBy('paid_at')->get()
            ->map(fn ($p) => [$p->paid_at?->format('Y-m-d H:i'), $p->receipt_number, $p->member?->user?->name, $p->member?->user?->phone,
                $p->methodLabel(), (float) $p->amount, $p->recorder?->name ?? ($p->isOnline() ? 'Online' : ''), $p->isReversed() ? 'Reversed: '.$p->reverse_reason : 'Paid', $p->note]);

        return CsvExportService::download($rows, ['Date', 'Receipt', 'Parent', 'Phone', 'How', 'Amount', 'Taken by', 'Status', 'Note'], 'pta-payments-'.now()->format('Y-m-d').'.csv');
    }

    // ── Money log ───────────────────────────────────────────────────────────

    public function log(Request $request): View
    {
        $this->requireCollectPta();
        $f = $this->logFilters($request);

        return view('admin.pta.money-log', ['f' => $f,
            'entries' => $this->logQuery($f)->with(['user:id,name', 'member.user:id,name'])->latest('created_at')->latest('id')->paginate(40)->withQueryString(),
            'people' => User::whereIn('id', PtaMoneyLog::whereNotNull('user_id')->distinct()->pluck('user_id'))->orderBy('name')->get(['id', 'name'])]);
    }

    public function logExport(Request $request)
    {
        $this->requireCollectPta();
        $rows = $this->logQuery($this->logFilters($request))->with(['user:id,name', 'member.user:id,name'])->orderBy('created_at')->get()
            ->map(fn ($e) => [$e->created_at?->format('Y-m-d H:i'), PtaMoneyLog::ACTIONS[$e->action] ?? $e->action, $e->subject,
                $e->amount !== null ? (float) $e->amount : '', $e->member?->user?->name, $e->user?->name ?? 'Parent / system']);

        return CsvExportService::download($rows, ['When', 'Action', 'What', 'Amount', 'Parent', 'By'], 'pta-money-log-'.now()->format('Y-m-d').'.csv');
    }

    private function logFilters(Request $request): array
    {
        return [
            'action' => array_key_exists((string) $request->query('action'), PtaMoneyLog::ACTIONS) ? $request->query('action') : null,
            'by' => $request->integer('by') ?: null,
            'q' => trim((string) $request->query('q', '')),
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];
    }

    private function logQuery(array $f): Builder
    {
        return PtaMoneyLog::query()
            ->when($f['action'], fn ($q) => $q->where('action', $f['action']))
            ->when($f['by'], fn ($q) => $q->where('user_id', $f['by']))
            ->when($f['from'], fn ($q) => $q->where('created_at', '>=', $f['from']->copy()->startOfDay()))
            ->when($f['to'], fn ($q) => $q->where('created_at', '<=', $f['to']->copy()->endOfDay()))
            ->when($f['q'] !== '', fn ($q) => $q->where('subject', 'like', '%'.$f['q'].'%'));
    }

    // ── Instalment plans ────────────────────────────────────────────────────

    public function planStore(Request $request, PtaMember $member, PtaInstalmentService $instalments)
    {
        $this->requireCollectPta();
        $data = $request->validate([
            'parts' => 'required|integer|min:2|max:12',
            'start' => 'required|date|after_or_equal:today',
            'interval' => 'required|in:'.implode(',', array_keys(PtaInstalmentService::INTERVALS)),
            'note' => 'nullable|string|max:150',
        ]);
        $plan = $instalments->create($member->load('user:id,name'), (int) $data['parts'], Carbon::parse($data['start']), $data['interval'], $request->boolean('remind'), $data['note'] ?? null);

        return back()->with('success', 'Instalment plan made: '.$plan->instalments->count().' parts of about '.school_currency().' '.number_format((float) $plan->instalments->first()->amount, 2).'.');
    }

    public function planCancel(PtaInstalmentPlan $plan, PtaInstalmentService $instalments)
    {
        $this->requireCollectPta();
        abort_unless($plan->status === 'active', 404);
        $instalments->cancel($plan->load('member.user:id,name'));

        return back()->with('success', 'Instalment plan cancelled. The bills are unchanged.');
    }

    private function date($v): ?Carbon
    {
        try {
            return $v ? Carbon::createFromFormat('Y-m-d', (string) $v)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
