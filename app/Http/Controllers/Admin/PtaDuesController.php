<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PtaAccess;
use App\Http\Controllers\Controller;
use App\Models\PtaBudget;
use App\Models\PtaDonation;
use App\Models\PtaDue;
use App\Models\PtaDuePayment;
use App\Models\PtaExpense;
use App\Models\PtaMeeting;
use App\Models\PtaMember;
use App\Models\PtaMoneyLog;
use App\Models\PtaProject;
use App\Models\Term;
use App\Services\CsvExportService;
use App\Services\PtaAudienceService;
use App\Services\PtaBillingService;
use App\Services\PtaDuesPaymentService;
use App\Services\PtaInstalmentService;
use App\Services\PtaPaymentLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** PTA money in: Finance, billing parents, payments, reminders, who owes and statements. */
class PtaDuesController extends Controller
{
    use PtaAccess;

    /** Finance list filters for the kind of bill. */
    private const BILL_FILTERS = ['dues', 'fines', 'arrears'];

    public function __construct(private PtaBillingService $billing)
    {
        $this->requirePtaAccess();
    }

    // ── Finance ─────────────────────────────────────────────────────────────

    public function finance(Request $request, PtaDuesPaymentService $duesPay, PtaInstalmentService $instalments): View
    {
        $schoolId = auth()->user()->school_id;
        $term = Term::where('is_active', true)->first();
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $bill = in_array($request->query('bill'), self::BILL_FILTERS, true) ? $request->query('bill') : null;
        $fineMeeting = $bill === 'fines' && $request->integer('meeting') ? PtaMeeting::find($request->integer('meeting')) : null;

        $dues = PtaDue::with(['member.user:id,name,phone', 'term:id,name'])->where('school_id', $schoolId)
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($bill === 'dues', fn ($w) => $w->regularDues())
            ->when($bill === 'fines', fn ($w) => $w->fines())
            ->when($bill === 'arrears', fn ($w) => $w->owing()->whereNotNull('term_id')->where('term_id', '!=', (int) $term?->id))
            ->when($fineMeeting, fn ($w) => $w->where('meeting_id', $fineMeeting->id))
            ->when($q !== '', fn ($w) => $w->whereHas('member.user', fn ($u) => $u->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))))
            ->orderByRaw("CASE status WHEN 'unpaid' THEN 0 WHEN 'partial' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
        $byStatus = PtaDue::where('school_id', $schoolId)->selectRaw('status, COUNT(*) as c, SUM(amount) as a, SUM(paid_amount) as p')
            ->groupBy('status')->get()->keyBy('status');
        $totalIncome = (float) PtaDue::where('school_id', $schoolId)->sum('paid_amount');
        $totalTarget = (float) PtaDue::where('school_id', $schoolId)->sum('amount');
        $donationsTotal = (float) PtaDonation::sum('amount');

        $expenses = PtaExpense::with(['approver.user', 'project:id,name'])->where('school_id', $schoolId)->orderByDesc('expense_date')->get();
        $counted = $expenses->where('approval_status', '!=', 'rejected');
        $totalExpense = (float) $counted->sum('amount');
        $balance = $totalIncome + $donationsTotal - $totalExpense;
        $byCategory = $counted->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();
        $pendingExpenses = $expenses->where('approval_status', 'pending')->values();
        $budgets = PtaBudget::where('school_id', $schoolId)->orderByRaw("CASE status WHEN 'proposed' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")->get();
        $projects = PtaProject::whereIn('status', ['proposed', 'approved', 'active'])->orderBy('name')->get(['id', 'name']);
        $trend = $this->billing->moneyTrend();

        // The latest payments (office and online), and what came in online
        $latestPayments = PtaDuePayment::with('member.user:id,name,phone')->where('school_id', $schoolId)
            ->whereIn('status', ['success', 'pending', 'reversed'])->latest('id')->limit(10)->get();
        $online = PtaDuePayment::where('school_id', $schoolId)->where('status', 'success')->where('gateway', '!=', 'office')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(applied_amount), 0) as total')->first();
        // what each parent on this page owes in total, so a payment can cover their other bills too
        $owedBy = PtaDue::whereIn('member_id', $dues->pluck('member_id')->unique())->owing()
            ->groupBy('member_id')->selectRaw('member_id, SUM(amount - paid_amount) as owed')->pluck('owed', 'member_id');
        $plans = $instalments->overview($schoolId);

        $payUrl = $duesPay->onlineEnabled(current_school()) ? route('pta.pay', $duesPay->payToken(current_school())) : null;
        $payQr = $payUrl ? (string) QrCode::format('svg')->size(150)->margin(0)->errorCorrection('M')->generate($payUrl) : null;

        return view('admin.pta.finance', compact('dues', 'totalIncome', 'totalTarget', 'totalExpense', 'balance', 'expenses', 'budgets', 'term',
            'status', 'q', 'byStatus', 'donationsTotal', 'byCategory', 'pendingExpenses', 'projects', 'trend', 'latestPayments', 'online', 'payUrl', 'payQr', 'bill', 'fineMeeting', 'owedBy', 'plans'));
    }

    /** A single bill for one member, e.g. a parent who joined after the term's dues went out; money already paid gets a receipt. */
    public function store(Request $request, PtaPaymentLedger $ledger)
    {
        $this->requireManagePta();
        $data = $request->validate([
            'member_id' => 'required|exists:pta_members,id',
            'amount' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0|lte:amount',
        ]);
        $member = PtaMember::with('user:id,name,phone')->findOrFail($data['member_id']);
        $due = PtaDue::create(['school_id' => $member->school_id, 'member_id' => $member->id, 'term_id' => Term::where('is_active', true)->value('id'),
            'amount' => $data['amount'], 'paid_amount' => 0, 'status' => (float) $data['amount'] > 0 ? 'unpaid' : 'paid']);
        PtaMoneyLog::record($member->school_id, 'bill_single', $due->name().' billed to '.($member->user?->name ?? 'a parent'), (float) $due->amount, $member->id, ['due_id' => $due->id]);
        $paid = (float) ($data['paid_amount'] ?? 0);
        if ($paid > 0) {
            $payment = $ledger->takeOffice($member, $paid, 'cash', null, $due);

            return back()->with('success', 'Due recorded with a payment, receipt '.$payment->receipt_number.'.')->with('pta_receipt', route('admin.pta.payments.receipt', $payment));
        }

        return back()->with('success', 'Due recorded.');
    }

    /** Remove one bill nothing has been paid on (a mistake, or a parent who should not have been billed). */
    public function cancel(PtaDue $due)
    {
        $this->requireManagePta();
        $who = $due->member?->user?->name ?? 'the parent';

        return $this->billing->cancel($due)
            ? back()->with('success', 'Bill cancelled for '.$who.'.')
            : back()->with('error', 'This bill has a payment on it, so it can’t be cancelled.');
    }

    // ── Bill many parents ───────────────────────────────────────────────────

    public function bulk(PtaAudienceService $audience): View
    {
        $schoolId = auth()->user()->school_id;
        $term = Term::where('is_active', true)->first();
        $totalMembers = PtaMember::where('status', 'active')->count();
        $existingDues = $term ? PtaDue::where('term_id', $term->id)->regularDues()->count() : 0;
        $batches = PtaDue::whereNotNull('batch_id')->select('batch_id', DB::raw('MAX(label) as label'), DB::raw('COUNT(*) as cnt'), DB::raw('SUM(amount) as total'), DB::raw('SUM(paid_amount) as paid'), DB::raw('MIN(created_at) as created'), DB::raw("SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_cnt"), DB::raw('SUM(CASE WHEN paid_amount = 0 AND waived_at IS NULL THEN 1 ELSE 0 END) as cancellable'))
            ->groupBy('batch_id')->orderByDesc('created')->get();

        // Preview for "all parents" and the usual bill name; the picker refreshes it live
        $plan = $this->billing->plan($schoolId, $term?->id, null, old('label'));
        $preview = ['members' => count($plan['bill']), 'children' => $plan['children'], 'skipped' => $plan['skipped']];
        $termStats = $term ? PtaDue::where('term_id', $term->id)->regularDues()->selectRaw("SUM(amount) as total, SUM(paid_amount) as paid, SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_cnt")->first() : null;
        $labels = PtaDue::whereNotNull('label')->regularDues()->distinct()->orderBy('label')->limit(12)->pluck('label');
        $audienceOptions = $audience->options();

        return view('admin.pta.bulk-dues', compact('term', 'totalMembers', 'existingDues', 'batches', 'preview', 'termStats', 'labels', 'audienceOptions'));
    }

    /** Live count for the bill form: parents in the chosen groups, children, and who is skipped. */
    public function bulkPreview(Request $request, PtaAudienceService $audience)
    {
        $schoolId = auth()->user()->school_id;
        $groups = $audience->normalize((array) $request->input('audience', []));
        $plan = $this->billing->plan($schoolId, Term::where('is_active', true)->value('id'), $groups, (string) $request->query('label'));

        return response()->json($audience->preview($schoolId, $groups) + ['label' => $audience->describe($groups),
            'to_bill' => count($plan['bill']), 'children' => $plan['children'], 'skipped' => $plan['skipped']]);
    }

    public function bulkGenerate(Request $request, PtaAudienceService $audience)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'label' => 'nullable|string|max:80',
        ]);
        if (! Term::where('is_active', true)->exists()) {
            return back()->withInput()->with('error', 'Set an active term first. Dues are billed per term.');
        }
        $schoolId = auth()->user()->school_id;
        // validated() keeps only audience.mode, so read the groups from the request (normalize() cleans them)
        $groups = $audience->normalize((array) $request->input('audience', []) ?: null);
        if ($groups !== null && $audience->members($schoolId, $groups)->doesntExist()) {
            return back()->withInput()->with('error', 'Nobody matches the groups you picked. Choose other groups or bill all parents.');
        }
        @set_time_limit(120);
        $label = PtaDue::normalLabel($request->input('label'));
        $result = $this->billing->bill($schoolId, (float) $request->amount, null, $groups, $label);
        $what = '“'.($label ?? PtaDue::DEFAULT_LABEL).'”'.($groups ? ' for '.$audience->describe($groups) : '');
        if ($result['created'] === 0) {
            return back()->withInput()->with('error', $result['skipped']
                ? "No new bills: all {$result['skipped']} parents in this group already have {$what} this term. Give the bill a different name to charge them again."
                : 'No active PTA members to bill. Enroll parents first.');
        }

        return back()->with('success', 'Billed '.number_format($result['created']).' '.Str::plural('parent', $result['created']).' '.$what.', totalling '
            .school_currency().' '.number_format($result['total_amount'], 2).($result['skipped'] ? " ({$result['skipped']} skipped: already billed this term)." : '.'));
    }

    /** Undo a bill sent to many parents: every bill in it that nobody has paid on goes. */
    public function bulkCancel(string $batch)
    {
        $this->requireManagePta();
        abort_unless(PtaDue::where('batch_id', $batch)->exists(), 404);
        $r = $this->billing->cancelBatch($batch);

        return back()->with($r['cancelled'] ? 'success' : 'error', $r['cancelled']
            ? 'Cancelled '.number_format($r['cancelled']).' unpaid '.Str::plural('bill', $r['cancelled']).'.'.($r['kept'] ? ' '.number_format($r['kept']).' with a payment stay: cancel those one at a time in Finance after a refund.' : '')
            : 'Every bill in this round has a payment on it, so nothing was cancelled.');
    }

    public function sendReminders()
    {
        $schoolId = auth()->user()->school_id;
        if (! $this->smsLock("dues-{$schoolId}")) {
            return back()->with('error', 'Dues reminders are already being sent. Please wait a few minutes before sending again.');
        }

        return $this->smsQueuedResponse($this->billing->sendReminders($schoolId, current_school()), 'Dues reminder', 'Nobody owing dues is waiting for a reminder.');
    }

    // ── Online payments ─────────────────────────────────────────────────────

    /** A printable poster with the pay-by-QR code, for meetings and notice boards. */
    public function payPoster(PtaDuesPaymentService $payments): View
    {
        $school = current_school();
        abort_unless($payments->onlineEnabled($school), 404);
        $url = route('pta.pay', $payments->payToken($school));

        return view('admin.pta.pay-poster', ['school' => $school, 'url' => $url,
            'qr' => (string) QrCode::format('svg')->size(520)->margin(1)->errorCorrection('M')->generate($url)]);
    }

    /** Replace the pay-by-QR link; printed posters with the old code stop working. */
    public function newPayLink(PtaDuesPaymentService $payments)
    {
        $this->requireManagePta();
        $payments->newPayToken(current_school());

        return back()->with('success', 'New pay link made. Old QR posters no longer work, so print the new one.');
    }

    /** Ask Paystack about an online dues payment still waiting for confirmation. */
    public function checkOnlinePayment(PtaDuePayment $payment, PtaDuesPaymentService $payments)
    {
        $this->requireManagePta();

        return match ($payments->settle($payment)) {
            'paid' => back()->with('success', 'Paystack confirmed '.$payment->fresh()->receipt_number.'. The dues are updated.'),
            'failed' => back()->with('error', 'Paystack says this payment was not completed, so the dues are unchanged.'),
            default => back()->with('error', 'Paystack did not answer. Try again in a few minutes.'),
        };
    }

    // ── Reports ─────────────────────────────────────────────────────────────

    /** Who owes, by form, class, day/boarding, house or programme. */
    public function collections(Request $request): View
    {
        [$by, $bills] = $this->collectionArgs($request);

        return view('admin.pta.collections', ['by' => $by, 'bills' => $bills,
            'report' => $this->billing->collections(auth()->user()->school_id, $by, $bills)]);
    }

    public function collectionsExport(Request $request)
    {
        [$by, $bills] = $this->collectionArgs($request);
        $report = $this->billing->collections(auth()->user()->school_id, $by, $bills);
        $row = fn ($name, $r) => [$name, $r['parents'], $r['owing'], $r['billed'], $r['paid'], $r['waived'], $r['owed'], $r['arrears'], $r['pct'].'%'];

        return CsvExportService::download(
            collect([...array_map(fn ($r) => $row($r['name'], $r), $report['rows']), $row('All parents', $report['total'])]),
            [PtaBillingService::GROUP_BY[$by], 'Parents', 'Owing', 'Billed', 'Paid', 'Waived', 'Owed', 'Of which earlier terms', 'Collected'],
            'pta-collections-by-'.$by.'-'.now()->format('Y-m-d').'.csv');
    }

    private function collectionArgs(Request $request): array
    {
        $by = array_key_exists((string) $request->query('by'), PtaBillingService::GROUP_BY) ? $request->query('by') : 'form';
        $bills = array_key_exists((string) $request->query('bills'), PtaBillingService::BILLS) ? $request->query('bills') : 'all';

        return [$by, $bills];
    }

    /** A parent's statement: every bill, payment and waiver, ready to print. */
    public function statement(PtaMember $member): View
    {
        return view('pta.statement', $this->billing->statement($member) + [
            'receiptUrl' => auth()->user()->canAny(['manage_pta', 'collect_pta_dues']) ? fn ($p) => route('admin.pta.payments.receipt', $p) : null,
        ]);
    }
}
