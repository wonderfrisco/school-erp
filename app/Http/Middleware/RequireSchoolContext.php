<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * School pages need a school. A platform super admin has none of their own:
 * they manage schools from Super Admin → Schools and open one with "Login as".
 * Send them there instead of letting school pages fail.
 */
class RequireSchoolContext
{
    /** Admin pages that work without a school. */
    private const ALLOWED = [
        'admin.dashboard',
        'admin.password.*',
        'admin.notifications*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->school_id && ! $request->routeIs(...self::ALLOWED)) {
            if ($request->expectsJson()) {
                abort(409, 'Open a school first (Super Admin → Schools).');
            }

            return redirect()->route('super_admin.schools.index')
                ->with('info', 'That page belongs to a school. Choose a school below and use "Login as" to manage it.');
        }

        return $next($request);
    }
}
