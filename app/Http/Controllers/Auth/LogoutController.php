<?php
namespace App\Http\Controllers\Auth;
use App\Support\PortalSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LogoutController extends Controller {
    public function logout(Request $request) {
        PortalSession::signOut($request, 'web');
        return redirect()->route('login');
    }
}
