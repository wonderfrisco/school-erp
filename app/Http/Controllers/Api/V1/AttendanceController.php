<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Jobs\SendAbsenceSMSJob;
use App\Models\Attendance;
use Illuminate\Http\Request;

class AttendanceController extends Controller {
    public function index(Request $request) {
        return response()->json(Attendance::with(['student','class'])
            ->when($request->class_id, fn($q)=>$q->where('class_id',$request->class_id))
            ->when($request->date, fn($q)=>$q->whereDate('date',$request->date))
            ->when($request->term_id, fn($q)=>$q->where('term_id',$request->term_id))
            ->paginate($request->per_page ?? 50));
    }
    public function show(Attendance $attendance) { return response()->json($attendance); }
    public function store(Request $request) {
        $this->authorize('mark_attendance');
        $validated = $request->validate([
            'student_id'       => 'required',
            'class_id'         => 'required',
            'term_id'          => 'required',
            'academic_year_id' => 'required',
            'date'             => 'required|date',
            'status'           => 'required|in:present,absent,late,excused',
            'attendee_type'    => 'sometimes|in:student,staff',
            'notes'            => 'sometimes|nullable|string|max:500',
        ]);
        $validated['school_id'] = auth()->user()->school_id;
        $validated['marked_by'] = auth()->id();
        $att = Attendance::updateOrCreate(
            ['student_id' => $validated['student_id'], 'date' => $validated['date']],
            $validated
        );
        if ($att->status === 'absent' && $att->attendee_type !== 'staff') {
            SendAbsenceSMSJob::dispatch($att)->onQueue(config('school-erp.queues.notifications', 'notifications'));
        }
        return response()->json($att, 201);
    }
}
