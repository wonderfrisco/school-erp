<?php
namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetActiveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Check all guards — admin/staff use 'web', students use 'student_portal', parents use 'parent_portal'
        $user = $request->user()                          // web guard
             ?? auth('student_portal')->user()             // student portal guard
             ?? auth('parent_portal')->user()              // parent portal guard
             ?? auth('alumni_portal')->user();             // alumni portal guard

        if ($user && $user->school_id) {
            $school = School::find($user->school_id);
            $request->attributes->set('current_school_id', $user->school_id);
            $request->attributes->set('current_school', $school);
        } else {
            $request->attributes->set('current_school_id', null);
            $request->attributes->set('current_school', null);
        }

        return $next($request);
    }
}
