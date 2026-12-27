<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\AlumniDue;
use App\Models\AlumniDuePayment;
use App\Models\School;
use App\Services\AlumniDuesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DuesController extends Controller
{
    public function __construct(private AlumniDuesService $dues) {}

    public function index(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);

        return view('alumni.dues', [
            'school'        => $school,
            'alumni'        => $alumni,
            'dues'          => $this->dues->duesFor($alumni),
            'history'       => AlumniDuePayment::successful()->where('alumni_id', $alumni->id)
                                   ->with('due:id,title,period_year')->latest('paid_at')->get(),
            'onlineEnabled' => $this->dues->onlineEnabled($school),
            'association'   => $school->getSetting('alumni_association_name', '') ?: 'Old Students Association',
        ]);
    }

    public function pay(Request $request, School $school, AlumniDue $due): RedirectResponse
    {
        $alumni = $this->alumni($request);
        abort_unless($due->is_active && $due->appliesTo($alumni), 404);

        $result = $this->dues->initiate($school, $alumni, $due, route('alumni.dues.callback', $school->slug));

        return $result['url']
            ? redirect()->away($result['url'])
            : back()->withErrors(['payment' => $result['error']]);
    }

    /** Paystack sends the payer back here. Paid status is asked of Paystack, never taken from the URL. */
    public function callback(Request $request, School $school): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?? $request->query('trxref') ?? '');
        $payment   = $reference !== '' ? AlumniDuePayment::where('reference', $reference)->first() : null;

        if (! $payment) {
            return redirect()->route('alumni.dues', $school->slug)->withErrors(['payment' => 'Payment not found.']);
        }

        $back = redirect()->route('alumni.dues', $school->slug);

        return match ($this->dues->settle($payment)) {
            'paid'    => $back->with('success', 'Thank you! Your payment of '.school_currency().' '.number_format((float) $payment->amount, 2).' has been received.'),
            'pending' => $back->with('info', 'We are confirming your payment with Paystack. It will show here shortly.'),
            default   => $back->withErrors(['payment' => 'The payment was not completed. You have not been charged.']),
        };
    }

    public function receipt(Request $request, School $school, AlumniDuePayment $payment): View
    {
        $alumni = $this->alumni($request);
        abort_unless($payment->alumni_id === $alumni->id && $payment->status === 'success', 404);

        return view('alumni.dues-receipt', [
            'school'      => $school,
            'alumni'      => $alumni,
            'payment'     => $payment->load('due'),
            'association' => $school->getSetting('alumni_association_name', '') ?: 'Old Students Association',
        ]);
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }
}
