<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TutoringRequest;
use Illuminate\Http\Request;

class TutoringModerationController extends Controller
{
    public function index(Request $request)
    {
        $query = TutoringRequest::with('student', 'subject', 'responses')
            ->withCount('responses');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $requests = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'open' => TutoringRequest::where('status', 'open')->count(),
            'matched' => TutoringRequest::where('status', 'matched')->count(),
            'closed' => TutoringRequest::where('status', 'closed')->count(),
        ];

        return view('admin.tutoring.index', compact('requests', 'stats'));
    }

    public function close(TutoringRequest $request)
    {
        $request->update(['status' => 'closed', 'closed_at' => now()]);

        return back()->with('success', 'Tutoring request closed.');
    }
}
