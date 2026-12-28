<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Visitor;
use App\Services\VisitorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitorController extends Controller
{
    public function __construct(private VisitorService $visitors) {}

    public function index(Request $request): View
    {
        $this->authorize('view_visitors');

        $query = Visitor::with('host:id,full_name')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->search, fn ($q) => $q->where(function ($s) use ($request) {
                $s->where('visitor_name', 'like', "%{$request->search}%")
                  ->orWhere('badge_code', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            }))
            ->orderByDesc('checked_in_at');

        $visits = $query->paginate(25)->withQueryString();

        $stats = [
            'on_site' => Visitor::where('status', 'checked_in')->count(),
            'today' => Visitor::whereDate('checked_in_at', today())->count(),
            'this_week' => Visitor::where('checked_in_at', '>=', now()->startOfWeek())->count(),
        ];

        return view('admin.visitors.index', compact('visits', 'stats'));
    }

    public function show(Visitor $visitor): View
    {
        $this->authorize('view_visitors');
        $visitor->load(['host', 'checkedInBy', 'checkedOutBy']);

        return view('admin.visitors.show', compact('visitor'));
    }

    public function checkOut(Visitor $visitor)
    {
        $this->authorize('manage_visitors');

        if (!$visitor->isOnSite()) {
            return back()->with('error', 'Visitor is already checked out.');
        }

        $this->visitors->checkOut($visitor, auth()->id());

        return back()->with('success', "{$visitor->visitor_name} has been checked out.");
    }

    public function searchHostStaff(Request $request)
    {
        $this->authorize('manage_visitors');

        return response()->json($this->visitors->searchHostStaff($request->q, internal: true));
    }

    public function printPass(Visitor $visitor)
    {
        $this->authorize('view_visitors');

        $path = $this->visitors->generatePass($visitor);

        return response()->download($path, "visitor-pass-{$visitor->badge_code}.pdf");
    }
}
