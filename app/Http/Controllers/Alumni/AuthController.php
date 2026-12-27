<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\School;
use App\Services\AlumniService;
use App\Services\LoginCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Alumni portal login: index number, then a one-time code sent by SMS to the
 * phone on the alumni record. There is no password.
 *
 * A known and an unknown index number get the same "we've sent a code"
 * response, so the page is not a lookup tool. (Only the rate-limit and
 * gateway-failure warnings, which can only happen for real records, differ.)
 */
class AuthController extends Controller
{
    private const SESSION = 'alumni_login';
    private const PURPOSE = 'alumni_login';

    public function __construct(private LoginCodeService $codes, private AlumniService $alumni) {}

    public function showLogin(School $school): View|RedirectResponse
    {
        if ($this->loggedIn()) {
            return redirect()->route('alumni.dashboard', $school->slug);
        }

        return view('alumni.auth.login', compact('school'));
    }

    public function sendCode(Request $request, School $school): RedirectResponse
    {
        $data  = $request->validate(['index_number' => 'required|string|max:50']);
        $index = strtoupper(trim($data['index_number']));

        $alumni = Alumni::where('index_number', $index)->where('status', Alumni::STATUS_ACTIVE)->first();

        $request->session()->put(self::SESSION, [
            'school_id' => $school->id,
            'alumni_id' => $alumni?->id,
            'index'     => $index,
        ]);

        $status = $this->sendLoginCode($alumni, $school);

        return redirect()->route('alumni.verify', $school->slug)->with($this->flashFor($status));
    }

    public function showVerify(Request $request, School $school): View|RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state || (int) $state['school_id'] !== $school->id) {
            return redirect()->route('alumni.login', $school->slug);
        }

        return view('alumni.auth.verify', [
            'school'    => $school,
            'action'    => route('alumni.verify.post', $school->slug),
            'resendUrl' => route('alumni.resend', $school->slug),
            'backUrl'   => route('alumni.login', $school->slug),
            'heading'   => 'Enter your code',
            'intro'     => "If {$state['index']} is registered, we've sent a 6-digit code by SMS to the phone number on your alumni record.",
        ]);
    }

    public function verify(Request $request, School $school): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $state  = $request->session()->get(self::SESSION);
        $alumni = $state && (int) $state['school_id'] === $school->id && $state['alumni_id']
            ? Alumni::where('status', Alumni::STATUS_ACTIVE)->find($state['alumni_id'])
            : null;

        if (! $alumni || ! $this->codes->verify($this->identifier($alumni), self::PURPOSE, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or request a new code.']);
        }

        $user = $this->alumni->ensureAccount($alumni);

        // The code reached this phone, so the number on record is now confirmed.
        $alumni->forceFill([
            'contact_verified_at' => $alumni->contact_verified_at ?? now(),
            'last_login_at'       => now(),
        ])->save();

        $request->session()->forget(self::SESSION);
        Auth::guard('alumni_portal')->login($user);
        $request->session()->regenerate();

        return redirect()->route('alumni.dashboard', $school->slug);
    }

    public function resend(Request $request, School $school): RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state || (int) $state['school_id'] !== $school->id) {
            return redirect()->route('alumni.login', $school->slug);
        }

        $alumni = $state['alumni_id'] ? Alumni::where('status', Alumni::STATUS_ACTIVE)->find($state['alumni_id']) : null;

        return back()->with($this->flashFor($this->sendLoginCode($alumni, $school)));
    }

    public function logout(Request $request, School $school): RedirectResponse
    {
        Auth::guard('alumni_portal')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('alumni.login', $school->slug)->with('success', 'You have been logged out.');
    }

    /** Sends a code when the record exists and has a valid phone; otherwise pretends to. */
    private function sendLoginCode(?Alumni $alumni, School $school): string
    {
        $phone = $alumni?->smsPhone();
        if (! $alumni || ! $phone) {
            return LoginCodeService::SENT;
        }

        return $this->codes->issue(
            $this->identifier($alumni),
            self::PURPOSE,
            $phone,
            $school,
            "{code} is your {$school->name} alumni portal code. It expires in ".LoginCodeService::TTL_MINUTES.' minutes. Never share it.'
        );
    }

    private function flashFor(string $status): array
    {
        return match ($status) {
            LoginCodeService::COOLDOWN => ['warning' => 'Please wait a minute before requesting another code.'],
            LoginCodeService::LIMITED  => ['warning' => 'Too many codes requested. Please try again in an hour.'],
            LoginCodeService::FAILED   => ['warning' => 'We could not send the SMS right now. Please try again shortly.'],
            default                    => [],
        };
    }

    private function identifier(Alumni $alumni): string
    {
        return "alumni:{$alumni->school_id}:{$alumni->id}";
    }

    private function loggedIn(): bool
    {
        $user = Auth::guard('alumni_portal')->user();

        return $user && (int) $user->school_id === (int) current_school_id();
    }
}
