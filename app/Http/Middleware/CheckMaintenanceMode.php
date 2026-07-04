<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next)
    {
        $school = current_school();
        if ($school && $school->getSetting('maintenance_mode', 'false') === 'true') {
            $message = $school->getSetting('maintenance_message', 'The portal is currently undergoing maintenance. Please check back later.');
            return response()->view('maintenance', compact('message', 'school'), 503);
        }
        return $next($request);
    }
}
