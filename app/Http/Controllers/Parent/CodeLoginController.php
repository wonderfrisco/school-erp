<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\LoginCodeService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Parent portal sign-in with a phone number and a one-time code sent by SMS.
 *
 * Most parent accounts were created from the admission record with only a
 * phone number (a placeholder email and a random password), so email sign-in
 * and "Forgot password" can't reach them. Email + password stays available.
 *
 * - A known and an unknown number get the same "we've sent a code" reply, so
 *   the page can't be used to find out which numbers are registered.
 * - A number on more than one parent account can't sign in this way: we can't
 *   tell which account is asking.
 * - Codes are hashed, expire after 10 minutes, burn after 5 wrong guesses, and
 *   are rate-limited per account (LoginCodeService) and per IP (route
 *   throttles), which also caps what the page can cost in SMS.
 */
class CodeLoginController extends Controller
{
    private const SESSION = 'parent_code_login';
    private const PURPOSE = 'parent_login';

    public function __construct(private LoginCodeService $codes) {}

    public function sendCode(Request $request): RedirectResponse
    {
        $data = $request->validate(['phone' => 'required|string|max:30']);
        $phone = PhoneNumber::normalizeGhana($data['phone']);

        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter a Ghana phone number, for example 024 123 4567.']);
        }

        $user = $this->resolve($phone);

        $request->session()->put(self::SESSION, ['user_id' => $user?->id, 'phone' => $phone]);

        return redirect()->route('parent.login.code.verify')->with($this->flashFor($this->sendLoginCode($user, $phone)));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state) {
            return redirect()->route('parent.login');
        }

        return view('parent.auth.verify', ['maskedPhone' => $this->mask($state['phone'])]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $state = $request->session()->get(self::SESSION);
        $user = $state && $state['user_id'] ? $this->eligible(User::find($state['user_id'])) : null;

        if (! $user || ! $this->codes->verify($this->identifier($user), self::PURPOSE, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or request a new code.']);
        }

        $request->session()->forget(self::SESSION);
        Auth::guard('parent_portal')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('parent.dashboard');
    }

    public function resend(Request $request): RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state) {
            return redirect()->route('parent.login');
        }

        $user = $state['user_id'] ? $this->eligible(User::find($state['user_id'])) : null;
        $status = $this->sendLoginCode($user, $state['phone']);

        return back()->with($this->flashFor($status) ?: ['success' => 'A new code is on its way.']);
    }

    /** The one active parent account on this number, in any school. */
    private function resolve(string $phone): ?User
    {
        $local = '0'.substr($phone, 4);
        $forms = [$phone, substr($phone, 1), $local];

        $matches = User::whereIn('phone', $forms)->where('role', 'parent')->limit(2)->get();
        if ($matches->isEmpty()) {
            $matches = $this->messyMatches($phone);
        }

        return $matches->count() === 1 ? $this->eligible($matches->first()) : null;
    }

    /**
     * Parent accounts whose number on record is typed loosely: two numbers in
     * one field ("0208124934/0244138342"), spaces, a letter O for a zero. The
     * account's own phone and its guardian records both count.
     */
    private function messyMatches(string $phone): \Illuminate\Support\Collection
    {
        $hint = '%'.substr($phone, -3).'%';
        $holds = fn ($raw) => in_array($phone, PhoneNumber::ghanaAll($raw), true);

        $ids = User::where('role', 'parent')->where('phone', 'like', $hint)->limit(500)->get(['id', 'phone'])
            ->filter(fn ($u) => $holds($u->phone))->pluck('id')
            ->merge(\App\Models\Guardian::withoutGlobalScopes()->whereNotNull('user_id')->where('phone_number', 'like', $hint)
                ->limit(500)->get(['user_id', 'phone_number'])->filter(fn ($g) => $holds($g->phone_number))->pluck('user_id'))
            ->unique();

        return $ids->count() > 2 ? collect() : User::whereIn('id', $ids)->where('role', 'parent')->get();
    }

    private function eligible(?User $user): ?User
    {
        if (! $user || $user->role !== 'parent' || ! $user->is_active || $user->isLocked()) {
            return null;
        }

        $school = School::find($user->school_id);

        return $school && $school->getSetting('parent_code_login', true) ? $user : null;
    }

    /** Sends a code when the account may use this sign-in; otherwise pretends to. */
    private function sendLoginCode(?User $user, string $phone): string
    {
        if (! $user) {
            return LoginCodeService::SENT;
        }

        $school = School::find($user->school_id);

        return $this->codes->issue(
            $this->identifier($user),
            self::PURPOSE,
            $phone,
            $school,
            "{code} is your {$school->name} parent portal sign-in code. It expires in ".LoginCodeService::TTL_MINUTES.' minutes. Never share it with anyone.'
        );
    }

    private function flashFor(string $status): array
    {
        return match ($status) {
            LoginCodeService::COOLDOWN => ['warning' => 'Please wait a minute before requesting another code.'],
            LoginCodeService::LIMITED => ['warning' => 'Too many codes requested. Please try again in an hour.'],
            LoginCodeService::FAILED => ['warning' => 'We could not send the SMS right now. Please try again shortly.'],
            default => [],
        };
    }

    private function mask(string $phone): string
    {
        $local = '0'.substr($phone, 4);

        return substr($local, 0, 3).' ••• '.substr($local, -4);
    }

    private function identifier(User $user): string
    {
        return "parent:{$user->school_id}:{$user->id}";
    }
}
