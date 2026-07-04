<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, LoginHistory, User};
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view_audit_logs');

        $logs = AuditLog::with(['user'])
            ->when($request->action, fn($q) => $q->where('action', 'like', "%{$request->action}%"))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->model_type, fn($q) => $q->where('model_type', 'like', "%{$request->model_type}%"))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->orderByDesc('created_at')->paginate(30)->withQueryString();

        $users = User::where('school_id', auth()->user()->school_id)
            ->where('is_active', true)->orderBy('name')
            ->select('id', 'name')->get();

        $actionTypes = AuditLog::where('school_id', auth()->user()->school_id)
            ->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit.index', compact('logs', 'users', 'actionTypes'));
    }

    public function loginHistory(Request $request)
    {
        $this->authorize('view_audit_logs');

        $history = LoginHistory::with('user')
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('login_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('login_at', '<=', $request->date_to))
            ->orderByDesc('login_at')->paginate(30)->withQueryString();

        return view('admin.audit.login-history', compact('history'));
    }
}
