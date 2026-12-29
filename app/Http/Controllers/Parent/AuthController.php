<?php
namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\{User, Guardian};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, Log, DB};
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('parent_portal')->check()) {
            return redirect()->route('parent.dashboard');
        }
        return view('parent.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withInput(['email' => $request->email])
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        // Check guardian by user_id
        $guardianCount = Guardian::where('user_id', $user->id)->count();
        if ($guardianCount === 0) {
            // Try match by email and auto-link
            // Only a first (primary) guardian may have an account: one per family.
            $byEmail = Guardian::where('email', $user->email)->where('priority', 'primary')->first();
            if ($byEmail) {
                $byEmail->update(['user_id' => $user->id]);
                $guardianCount = 1;
            }
        }

        // Get role safely
        try {
            $role = $user->getAttribute('role') ?? '';
        } catch (\Throwable) {
            $role = '';
        }

        Log::info("Parent login", [
            'email'          => $user->email,
            'user_id'        => $user->id,
            'guardian_count' => $guardianCount,
            'role'           => $role,
        ]);

        if ($guardianCount === 0 && $role !== 'parent') {
            return back()->withInput(['email' => $request->email])
                ->withErrors(['email' => 'Access denied. No guardian record found for this account. Please contact the school.']);
        }

        Auth::guard('parent_portal')->login($user, $request->boolean('remember'));
        return redirect()->route('parent.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('parent_portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('parent.login')->with('success', 'You have been signed out.');
    }

    public function showForgot()
    {
        return view('parent.auth.forgot-password');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $guardianCount = Guardian::where('user_id', $user->id)
                ->orWhere('email', $user->email)->count();
            try { $role = $user->getAttribute('role') ?? ''; } catch (\Throwable) { $role = ''; }

            if ($guardianCount > 0 || $role === 'parent') {
                $token = Str::random(64);
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $user->email],
                    ['token' => Hash::make($token), 'created_at' => now()]
                );
                $resetUrl = route('parent.reset', ['token' => $token, 'email' => $user->email]);
                try {
                    \Illuminate\Support\Facades\Mail::send(
                        'parent.auth.reset-email',
                        ['user' => $user, 'resetUrl' => $resetUrl],
                        fn($m) => $m->to($user->email)->subject('Reset Your Parent Portal Password')
                    );
                } catch (\Throwable $e) {
                    Log::warning('Parent reset email failed: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', 'If that email is registered, you will receive a password reset link shortly.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('parent.auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'                 => 'required|email',
            'token'                 => 'required',
            'password'              => 'required|min:8|confirmed',
            'password_confirmation' => 'required',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return back()->withErrors(['email' => 'Invalid or expired reset link.']);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->withErrors(['email' => 'This reset link has expired.']);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Account not found.']);
        }

        $user->update(['password' => Hash::make($request->password)]);
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('parent.login')
            ->with('success', 'Password reset successfully. Please sign in.');
    }
}
