<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetKioskTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // The {school:slug} route param may already be resolved to a School model
        // by implicit binding, or still be the raw slug string — handle both.
        $param = $request->route('school');
        $school = $param instanceof School
            ? $param
            : School::where('slug', $param)->where('is_active', true)->firstOrFail();

        abort_unless($school->is_active, 404);

        $request->attributes->set('current_school_id', $school->id);
        $request->attributes->set('current_school', $school);

        return $next($request);
    }
}
