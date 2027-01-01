<?php

namespace App\Http\Controllers;

use App\Models\PtaDuePayment;
use App\Models\PtaMember;
use App\Models\School;
use App\Services\LoginCodeService;
use App\Services\PtaDuesPaymentService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pay PTA dues by scanning the school's QR code: no portal sign-in.
 * /pta/pay/{token}: the parent enters their phone number, confirms it with
 * a one-time SMS code, sees what they owe and pays through Paystack.
 *
 * The reply is the same whether or not a number is known and nothing about a
 * parent shows before the code is confirmed, so the poster can't be used to
 * look people up. A confirmed number stays signed in here for 30 minutes.
 */
class PtaPayController extends Controller
{
    private const PURPOSE = 'pta_pay';

    private const MINUTES = 30;

    public function __construct(private PtaDuesPaymentService $payments) {}

    public function show(Request $request, string $token): View
    {
        $school = $this->school($token);
        $member = $this->verifiedMember($request, $school);
        $data = ['school' => $school, 'token' => $token, 'online' => $this->payments->onlineEnabled($school), 'member' => $member,
            'step' => $member ? 'pay' : ($request->session()->has($this->key($school, 'step')) ? 'code' : 'phone')];

        if ($member) {
            $data['dues'] = $member->owedDues();
            $data['children'] = DB::table('guardians')->join('students', 'students.id', '=', 'guardians.student_id')
                ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
                ->where('guardians.user_id', $member->user_id)->where('students.is_active', true)
                ->get(['students.full_name', 'classes.name as class_name'])->unique('full_name')->values();
        }

        return view('pta.pay', $data);
    }

    public function send(Request $request, string $token, LoginCodeService $codes): RedirectResponse
    {
        $school = $this->school($token);
        $data = $request->validate(['phone' => 'required|string|max:30']);
        $phone = PhoneNumber::normalizeGhana($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter the Ghana phone number the school has for you, for example 024 123 4567.']);
        }

        $member = $this->payments->memberByPhone($school, $phone);
        $request->session()->put($this->key($school, 'step'), ['member' => $member?->id]);
        if ($member) {
            $status = $codes->issue("pta-pay:{$member->id}", self::PURPOSE, $phone, $school,
                "{code} is your code to pay {$school->name} PTA dues. It expires in ".LoginCodeService::TTL_MINUTES.' minutes.');
            if ($status === LoginCodeService::COOLDOWN || $status === LoginCodeService::LIMITED) {
                return back()->with('error', 'A code was sent a moment ago. Please wait a minute and try again.');
            }
        }

        return back()->with('success', 'If this number is on the PTA list, a 6-digit code is on its way by SMS.');
    }

    public function verify(Request $request, string $token, LoginCodeService $codes): RedirectResponse
    {
        $school = $this->school($token);
        $request->validate(['code' => 'required|string|max:10']);
        $memberId = $request->session()->get($this->key($school, 'step').'.member');

        if (! $memberId || ! $codes->verify("pta-pay:{$memberId}", self::PURPOSE, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or start again.']);
        }
        $request->session()->forget($this->key($school, 'step'));
        $request->session()->put($this->key($school, 'member'), ['id' => $memberId, 'until' => now()->addMinutes(self::MINUTES)->timestamp]);

        return back();
    }

    public function start(Request $request, string $token): RedirectResponse
    {
        $school = $this->school($token);
        $member = $this->verifiedMember($request, $school);
        if (! $member) {
            return redirect()->route('pta.pay', $token)->with('error', 'Please confirm your phone number again.');
        }

        $r = $this->payments->start($member, $school, $member->user, route('pta.pay.done', $token));

        return $r['url'] ? redirect()->away($r['url']) : back()->with('error', $r['error']);
    }

    /** Back from Paystack: the reference is only a hint; Paystack is asked whether it was paid. */
    public function done(Request $request, string $token): View|RedirectResponse
    {
        $school = $this->school($token);
        $payment = PtaDuePayment::withoutGlobalScopes()->where('school_id', $school->id)
            ->where('reference', (string) ($request->query('reference') ?? $request->query('trxref')))->first();
        if (! $payment) {
            return redirect()->route('pta.pay', $token)->with('error', 'We could not find that payment. If money left your account, please contact the school.');
        }

        $outcome = $this->payments->settle($payment);
        if ($outcome === 'failed') {
            return redirect()->route('pta.pay', $token)->with('error', 'The payment was not completed. You have not been charged; you can try again.');
        }

        return view('pta.pay-done', ['school' => $school, 'token' => $token, 'payment' => $payment->fresh(), 'outcome' => $outcome,
            'left' => (float) PtaMember::withoutGlobalScopes()->find($payment->member_id)?->owedDues()->sum(fn ($d) => $d->balance())]);
    }

    public function restart(Request $request, string $token): RedirectResponse
    {
        $school = $this->school($token);
        $request->session()->forget([$this->key($school, 'step'), $this->key($school, 'member')]);

        return redirect()->route('pta.pay', $token);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function school(string $token): School
    {
        $school = $this->payments->schoolForPayToken($token);
        abort_unless($school, 404);

        return $school;
    }

    private function key(School $school, string $what): string
    {
        return "pta_pay.{$school->id}.{$what}";
    }

    private function verifiedMember(Request $request, School $school): ?PtaMember
    {
        $v = $request->session()->get($this->key($school, 'member'));
        if (! $v || $v['until'] < now()->timestamp) {
            return null;
        }

        return PtaMember::withoutGlobalScopes()->where('school_id', $school->id)->where('status', 'active')->with('user')->find($v['id']);
    }
}
