<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use App\Services\LoginCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Staff sign-in with a staff ID and a one-time code sent by SMS to the phone
 * on the staff record. Password sign-in is unchanged and stays available.
 *
 * - Admin and finance roles can't use it: their accounts are worth a SIM
 *   swap, so they keep their password.
 * - A known and an unknown staff ID get the same "we've sent a code" reply,
 *   so the page can't be used to find out which IDs exist.
 * - Codes are hashed, expire after 10 minutes, burn after 5 wrong guesses,
 *   and are rate-limited per staff member (LoginCodeService) and per IP
 *   (route throttles), which also caps what the page can cost in SMS.
 */
class StaffCodeLoginController extends Controller
{
    private const SESSION = 'staff_code_login';
    private const PURPOSE = 'staff_login';

    /** Roles that must sign in with their password. */
    public const PASSWORD_ONLY_ROLES = [
        'super_admin', 'school_admin', 'headmaster', 'assistant_headmaster', 'accountant', 'bursar',
    ];

    public function __construct(private LoginCodeService $codes) {}

    public function showForm(): View
    {
        return view('auth.login', LoginController::pageData() + ['mode' => 'code']);
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $data = $request->validate(['staff_id' => 'required|string|max:50']);
        $staffId = strtoupper(trim($data['staff_id']));

        [$staff, $user] = $this->resolve($staffId);

        $request->session()->put(self::SESSION, [
            'staff_id' => $staff?->id,
            'label' => $staffId,
        ]);

        return redirect()->route('login.code.verify')->with($this->flashFor($this->sendLoginCode($staff, $user)));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state) {
            return redirect()->route('login.code');
        }

        return view('auth.login', LoginController::pageData() + ['mode' => 'verify', 'staffLabel' => $state['label']]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:10']);

        $state = $request->session()->get(self::SESSION);
        [$staff, $user] = $state && $state['staff_id'] ? $this->resolveById((int) $state['staff_id']) : [null, null];

        if (! $staff || ! $user || ! $this->codes->verify($this->identifier($staff), self::PURPOSE, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or request a new code.']);
        }

        $request->session()->forget(self::SESSION);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        if (! $state) {
            return redirect()->route('login.code');
        }

        [$staff, $user] = $state['staff_id'] ? $this->resolveById((int) $state['staff_id']) : [null, null];
        $status = $this->sendLoginCode($staff, $user);

        return back()->with($this->flashFor($status) ?: ['status' => 'A new code is on its way.']);
    }

    /**
     * Find the one active staff member with this ID who may sign in by code.
     * Two staff (in any school) sharing an ID means neither can: we can't
     * tell who is asking.
     *
     * @return array{0: ?Staff, 1: ?User}
     */
    private function resolve(string $staffId): array
    {
        if ($staffId === '') {
            return [null, null];
        }

        $matches = Staff::withoutGlobalScope('school')
            ->whereRaw('UPPER(TRIM(staff_number)) = ?', [$staffId])
            ->where('status', 'active')
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $this->eligible($matches->first()) : [null, null];
    }

    /** @return array{0: ?Staff, 1: ?User} */
    private function resolveById(int $id): array
    {
        $staff = Staff::withoutGlobalScope('school')->where('status', 'active')->find($id);

        return $staff ? $this->eligible($staff) : [null, null];
    }

    /** @return array{0: ?Staff, 1: ?User} */
    private function eligible(Staff $staff): array
    {
        $user = $staff->user_id ? User::find($staff->user_id) : null;
        $school = $user ? School::find($user->school_id) : null;

        if (! $user || ! $user->is_active || $user->isLocked() || ! $school
            || ! $school->getSetting('staff_code_login', true)
            || in_array($user->role, ['parent', 'student', 'alumni'], true)
            || in_array($user->role, self::PASSWORD_ONLY_ROLES, true)
            || $user->getRoleNames()->intersect(self::PASSWORD_ONLY_ROLES)->isNotEmpty()) {
            return [null, null];
        }

        return [$staff, $user];
    }

    private function phoneFor(Staff $staff, User $user): ?string
    {
        foreach ([$staff->phone_number, $user->phone] as $phone) {
            if (is_string($phone) && trim($phone) !== '') {
                return trim($phone);
            }
        }

        return null;
    }

    /** Sends a code when the staff member may use this sign-in; otherwise pretends to. */
    private function sendLoginCode(?Staff $staff, ?User $user): string
    {
        $phone = $staff && $user ? $this->phoneFor($staff, $user) : null;
        if (! $phone) {
            return LoginCodeService::SENT;
        }

        $school = School::find($user->school_id);

        return $this->codes->issue(
            $this->identifier($staff),
            self::PURPOSE,
            $phone,
            $school,
            "{code} is your {$school->name} staff sign-in code. It expires in ".LoginCodeService::TTL_MINUTES.' minutes. Never share it with anyone.'
        );
    }

    private function flashFor(string $status): array
    {
        return match ($status) {
            LoginCodeService::COOLDOWN => ['warning' => 'Please wait a minute before requesting another code.'],
            LoginCodeService::LIMITED => ['warning' => 'Too many codes requested. Please try again in an hour, or sign in with your password.'],
            LoginCodeService::FAILED => ['warning' => 'We could not send the SMS right now. Please try again shortly, or sign in with your password.'],
            default => [],
        };
    }

    private function identifier(Staff $staff): string
    {
        return "staff:{$staff->school_id}:{$staff->id}";
    }
}
