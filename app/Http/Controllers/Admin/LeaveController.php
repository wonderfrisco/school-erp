<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Events\LeaveApplicationCreated;
use App\Events\LeaveDecision;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Services\AuditService;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('manage_leave');

        $applications = LeaveApplication::with(['staff','leaveType','approvedBy'])
            ->when($request->status, fn($q) => $q->where('status',$request->status))
            ->when($request->staff_id, fn($q) => $q->where('staff_id',$request->staff_id))
            ->orderByDesc('created_at')
            ->paginate(config('school-erp.pagination', 20))->withQueryString();

        $leaveTypes = LeaveType::where('is_active',true)->get();

        return view('admin.staff.leave', compact('applications','leaveTypes'));
    }

    public function apply(Request $request)
    {
        $this->authorize('apply_leave');

        $data = $request->validate([
            'staff_id'      => 'required|exists:staff,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date|after_or_equal:today',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'required|string|min:10|max:1000',
        ]);

        $days = now()->parse($data['start_date'])->diffInWeekdays(now()->parse($data['end_date'])) + 1;

        $application = LeaveApplication::create(array_merge($data, [
            'school_id'   => auth()->user()->school_id,
            'days_count'  => $days,
            'status'      => 'pending',
            'applied_by'  => auth()->id(),
        ]));

        event(new LeaveApplicationCreated($application));
        $this->audit->log('leave.applied', $application);
        return back()->with('success',"Leave application submitted for {$days} day(s).");
    }

    public function approve(Request $request, LeaveApplication $application)
    {
        $this->authorize('approve_leave');
        $request->validate(['approval_note' => 'nullable|string|max:500']);

        $application->update([
            'status'        => 'approved',
            'approval_note' => $request->approval_note,
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
        ]);

        event(new LeaveDecision($application));
        $this->audit->log('leave.approved', $application);

        return back()->with('success','Leave application approved.');
    }

    public function reject(Request $request, LeaveApplication $application)
    {
        $this->authorize('approve_leave');
        $request->validate(['approval_note' => 'required|string|min:5|max:500']);

        $application->update([
            'status'        => 'rejected',
            'approval_note' => $request->approval_note,
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
        ]);

        event(new LeaveDecision($application));
        $this->audit->log('leave.rejected', $application);

        return back()->with('success','Leave application rejected.');
    }
}

