<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        if (
            auth()->check() &&
            auth()->user()->force_password_change &&
            !$request->routeIs('admin.password.change', 'admin.password.update', 'logout')
        ) {
            return redirect()->route('admin.password.change')
                ->with('info', 'You must change your password before continuing.');
        }

        return $next($request);
    }
}
