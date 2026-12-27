<?php

namespace App\Http\Middleware;

use App\Models\Alumni;
use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alumni portal access: logged in on the alumni guard, holding the alumni
 * role, belonging to the school in the URL, with an active alumni record.
 */
class AuthenticateAlumni
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = $request->route('school');
        $slug   = $school instanceof School ? $school->slug : (string) $school;
        $guard  = Auth::guard('alumni_portal');
        $user   = $guard->user();

        $alumni = $user && $user->role === 'alumni' && (int) $user->school_id === (int) current_school_id()
            ? Alumni::where('user_id', $user->id)->where('status', Alumni::STATUS_ACTIVE)->first()
            : null;

        if (! $alumni) {
            if ($user) {
                $guard->logout();
            }

            return redirect()->route('alumni.login', $slug);
        }

        $request->attributes->set('alumni', $alumni);

        return $next($request);
    }
}
