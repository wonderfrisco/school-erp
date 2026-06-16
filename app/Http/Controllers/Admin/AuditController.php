<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{AuditLog,LoginHistory};
use Illuminate\Http\Request;

class AuditController extends Controller {
    public function index(Request $request) {
        $this->authorize('view_audit_logs');
        $logs = AuditLog::with(['user'])
            ->when($request->event, fn($q)=>$q->where('event','like',"%{$request->event}%"))
            ->when($request->user_id, fn($q)=>$q->where('user_id',$request->user_id))
            ->when($request->date_from, fn($q)=>$q->whereDate('created_at','>=',$request->date_from))
            ->when($request->date_to, fn($q)=>$q->whereDate('created_at','<=',$request->date_to))
            ->orderByDesc('created_at')->paginate(30)->withQueryString();
        return view('admin.audit.index', compact('logs'));
    }

    public function loginHistory(Request $request) {
        $this->authorize('view_audit_logs');
        $history = LoginHistory::with('user')
            ->when($request->user_id, fn($q)=>$q->where('user_id',$request->user_id))
            ->when($request->status, fn($q)=>$q->where('status',$request->status))
            ->orderByDesc('login_at')->paginate(30)->withQueryString();
        return view('admin.audit.login-history', compact('history'));
    }
}
