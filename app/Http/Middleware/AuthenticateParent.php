<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateParent
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('parent_portal')->check()) {
            return redirect()->route('parent.login');
        }

        $user = Auth::guard('parent_portal')->user();

        if ($user->role !== 'parent') {
            Auth::guard('parent_portal')->logout();
            return redirect()->route('parent.login')
                ->withErrors(['email' => 'This account does not have parent access.']);
        }

        return $next($request);
    }
}
