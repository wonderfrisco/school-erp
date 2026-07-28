<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\VisitorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitorKioskController extends Controller
{
    public function __construct(private VisitorService $visitors) {}

    public function show(School $school): View
    {
        return view('kiosk.visitors.show', compact('school'));
    }

    public function store(Request $request, School $school)
    {
        $data = $request->validate([
            'visitor_name' => 'required|string|max:200',
            'phone' => 'required|string|max:20',
            'id_number' => 'nullable|string|max:50',
            'purpose' => 'required|string|max:1000',
            'host_staff_id' => 'nullable|exists:staff,id',
        ]);

        $visitor = $this->visitors->checkIn($data, $school->id);

        return redirect()
            ->route('kiosk.visitors.confirmation', [$school->slug, $visitor->badge_code])
            ->with('success', 'Checked in successfully.');
    }

    public function confirmation(School $school, string $badgeCode): View
    {
        $visitor = \App\Models\Visitor::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('badge_code', $badgeCode)
            ->firstOrFail();

        return view('kiosk.visitors.confirmation', compact('school', 'visitor'));
    }

    public function checkoutForm(School $school): View
    {
        return view('kiosk.visitors.checkout', compact('school'));
    }

    public function checkout(Request $request, School $school)
    {
        $request->validate(['identifier' => 'required|string']);

        $visitor = $this->visitors->findByBadgeOrPhone($request->identifier);

        if (!$visitor) {
            return back()->with('error', 'No active visit found for that badge code or phone number.');
        }

        $this->visitors->checkOut($visitor);

        return redirect()
            ->route('kiosk.visitors.show', $school->slug)
            ->with('success', "Thanks, {$visitor->visitor_name} — you've been checked out.");
    }

    public function searchHostStaff(Request $request, School $school)
    {
        return response()->json($this->visitors->searchHostStaff($request->q));
    }
}
