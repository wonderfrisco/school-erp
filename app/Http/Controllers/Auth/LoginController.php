<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller {
    public function showForm() {
        return view('auth.login', self::pageData() + ['mode' => 'password']);
    }

    /** Branding for the sign-in page, shared with the staff-ID code sign-in. */
    public static function pageData(): array {
        $loginStyle = null;
        $loginBgImage = null;
        $primaryColor = '#059669';
        $codeLogin = false;
        try {
            $school = \App\Models\School::first();
            if ($school) {
                $loginStyle = $school->getSetting('login_background_style', 'gradient');
                $loginBgImage = $school->getSetting('login_background_image', '');
                $primaryColor = $school->getSetting('primary_color', '#059669');
                $codeLogin = (bool) $school->getSetting('staff_code_login', true);
            }
        } catch (\Throwable $e) {}
        return compact('loginStyle', 'loginBgImage', 'primaryColor', 'codeLogin');
    }

    public function login(Request $request) {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $field    = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [$field => $request->login, 'password' => $request->password];

        $user = \App\Models\User::where($field, $request->login)->first();
        if ($user && $user->isLocked()) {
            throw ValidationException::withMessages(['login' => 'Account locked due to too many failed attempts. Contact admin.']);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['login' => 'The provided credentials are incorrect.']);
        }

        $user = auth()->user();
        if (!$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'Your account is inactive. Contact admin.']);
        }

        // Portal accounts (parents, students, alumni) must never reach the staff panel.
        // Student accounts have predictable emails and date-of-birth passwords.
        $portalMessages = [
            'parent'  => 'Please use the Parent Portal to log in.',
            'student' => 'Please use the Student Portal to log in.',
            'alumni'  => 'Please use the Alumni Portal to log in.',
        ];
        if (isset($portalMessages[$user->role])) {
            Auth::logout();
            throw ValidationException::withMessages(['login' => $portalMessages[$user->role]]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
