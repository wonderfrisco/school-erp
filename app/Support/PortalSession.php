<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Staff, students, parents and alumni share one browser session (one
 * cookie). Signing out of one portal must not sign the others out or
 * change the security token their open pages use, e.g. a parent signing
 * out on the office computer while a staff PTA page is open.
 */
class PortalSession
{
    public const GUARDS = ['web', 'student_portal', 'parent_portal', 'alumni_portal'];

    /** Sign out of one portal; the session is wiped only when nobody else is signed in on it. */
    public static function signOut(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        $others = array_filter(self::GUARDS, fn ($g) => $g !== $guard && Auth::guard($g)->check());
        if ($others) {
            // new session id (so the old one can't be reused), same data and token
            $request->session()->migrate(true);

            return;
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
