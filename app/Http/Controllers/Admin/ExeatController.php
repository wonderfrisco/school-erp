<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ExeatRequest, SchoolClass, Student};
use App\Services\ExeatService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExeatController extends Controller
{
    public function __construct(private ExeatService $exeat) {}

    public function index(Request $request): View
    {
        $this->authorize('view_exeat');
        $query = ExeatRequest::with(['student.class', 'student.house', 'approver'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->class_id, fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->search, fn($q) => $q->whereHas('student', fn($s) => $s->where('full_name', 'like', "%{$request->search}%")))
            ->orderByDesc('created_at');

        $exeats = $query->paginate(25)->withQueryString();

        $stats = [
            'pending' => ExeatRequest::where('status', 'pending')->count(),
            'out' => ExeatRequest::where('status', 'out')->count(),
            'overdue' => ExeatRequest::where('status', 'overdue')->count(),
            'missing' => ExeatRequest::where('status', 'missing')->count(),
            'this_term' => ExeatRequest::where('created_at', '>=', \App\Models\Term::where('is_active', true)->value('start_date') ?? now()->startOfYear())->count(),
        ];

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.exeat.index', compact('exeats', 'stats', 'classes'));
    }

    public function create(): View
    {
        $this->authorize('manage_exeat');
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        return view('admin.exeat.create', compact('classes'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_exeat');
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'reason' => 'required|string|max:1000',
            'category' => 'required|in:medical,family,religious,personal,school_event',
            'urgency' => 'required|in:normal,urgent,emergency',
            'destination' => 'required|string|max:300',
            'guardian_contact' => 'required|string|max:20',
            'guardian_name' => 'nullable|string|max:200',
            'depart_date' => 'required|date',
            'depart_time' => 'nullable|date_format:H:i',
            'return_date' => 'required|date|after_or_equal:depart_date',
            'return_time' => 'nullable|date_format:H:i',
        ]);

        $student = Student::findOrFail($data['student_id']);
        $warnings = $this->exeat->validateRequest($data, $student);

        $exeat = $this->exeat->createRequest($data, $student, auth()->user(), 'admin');

        $msg = 'Exeat request created.';
        if ($warnings) $msg .= ' Warnings: ' . implode(' ', $warnings);

        return redirect()->route('admin.exeat.show', $exeat)->with('success', $msg);
    }

    public function show(ExeatRequest $exeat): View
    {
        $this->authorize('view_exeat');
        $exeat->load(['student.class', 'student.house', 'student.guardians', 'approver', 'requester']);

        $history = ExeatRequest::where('student_id', $exeat->student_id)
            ->where('id', '!=', $exeat->id)
            ->orderByDesc('created_at')->limit(10)->get();

        $termCount = ExeatRequest::termCountForStudent($exeat->student_id);
        $lateReturns = ExeatRequest::lateReturnCount($exeat->student_id);
        $warnings = $this->exeat->validateRequest($exeat->toArray(), $exeat->student);

        return view('admin.exeat.show', compact('exeat', 'history', 'termCount', 'lateReturns', 'warnings'));
    }

    public function approve(Request $request, ExeatRequest $exeat)
    {
        $this->authorize('approve_exeat');
        if ($exeat->status !== 'pending') return back()->with('error', 'Can only approve pending requests.');
        $this->exeat->approve($exeat, auth()->user(), $request->input('notes'));
        return back()->with('success', 'Exeat approved. Guardian notified via SMS & Email.');
    }

    public function deny(Request $request, ExeatRequest $exeat)
    {
        $this->authorize('approve_exeat');
        if ($exeat->status !== 'pending') return back()->with('error', 'Can only deny pending requests.');
        $request->validate(['notes' => 'required|string|max:500']);
        $this->exeat->deny($exeat, auth()->user(), $request->notes);
        return back()->with('success', 'Exeat denied. Guardian notified.');
    }

    public function markOut(ExeatRequest $exeat)
    {
        $this->authorize('manage_exeat');
        if ($exeat->status !== 'approved') return back()->with('error', 'Only approved exeats can be marked as out.');
        $this->exeat->markOut($exeat);
        return back()->with('success', 'Student marked as left campus. Guardian notified.');
    }

    public function markReturned(ExeatRequest $exeat)
    {
        $this->authorize('manage_exeat');
        if (!in_array($exeat->status, ['out', 'overdue'])) return back()->with('error', 'Invalid status for return.');
        $this->exeat->markReturned($exeat);
        $msg = 'Student marked as returned.';
        if ($exeat->wasLateReturn()) $msg .= ' (Late return recorded)';
        return back()->with('success', $msg);
    }

    public function bulkApprove(Request $request)
    {
        $this->authorize('approve_exeat');
        $ids = $request->input('exeat_ids', []);
        $notes = $request->input('notes', 'Bulk approved');
        $count = 0;
        foreach ($ids as $id) {
            $exeat = ExeatRequest::find($id);
            if ($exeat && $exeat->status === 'pending') {
                $this->exeat->approve($exeat, auth()->user(), $notes);
                $count++;
            }
        }
        return back()->with('success', "{$count} exeat(s) approved.");
    }

    public function searchStudents(Request $request)
    {
        $this->authorize('manage_exeat');
        $students = Student::where('is_active', true)
            ->where('status', 'Boarding')
            ->when($request->class_id, fn($q) => $q->where('class_id', $request->class_id))
            ->when($request->q, fn($q) => $q->where(function ($s) use ($request) {
                $s->where('full_name', 'like', "%{$request->q}%")
                  ->orWhere('index_number', 'like', "%{$request->q}%");
            }))
            ->with(['class:id,name', 'house:id,name', 'guardians:id,student_id,name,phone_number,email,priority'])
            ->limit(20)->get();

        return response()->json($students->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->full_name,
            'index' => $s->index_number,
            'class' => $s->class?->name,
            'house' => $s->house?->name,
            'guardian' => $s->guardians->first()?->name,
            'guardian_phone' => $s->guardians->first()?->phone_number,
        ]));
    }
}
