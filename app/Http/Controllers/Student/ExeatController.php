<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{ExeatRequest, Student};
use App\Services\ExeatService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExeatController extends Controller
{
    private function getStudent(): Student
    {
        return Student::where('user_id', auth('student_portal')->id())
            ->with(['class', 'house', 'guardians', 'school'])
            ->firstOrFail();
    }

    public function index(): View
    {
        $student = $this->getStudent();
        $exeats = ExeatRequest::where('student_id', $student->id)
            ->orderByDesc('created_at')->get();

        $pending = $exeats->where('status', 'pending')->count();
        $approved = $exeats->whereIn('status', ['approved', 'out'])->count();

        return view('student.exeat.index', compact('student', 'exeats', 'pending', 'approved'));
    }

    public function store(Request $request)
    {
        $student = $this->getStudent();

        if (strtolower($student->status) !== 'boarding') {
            return back()->with('error', 'Exeat is only available for boarding students.');
        }

        $data = $request->validate([
            'reason' => 'required|string|max:1000',
            'category' => 'required|in:medical,family,religious,personal,school_event',
            'urgency' => 'required|in:normal,urgent,emergency',
            'destination' => 'required|string|max:300',
            'guardian_contact' => 'required|string|max:20',
            'guardian_name' => 'nullable|string|max:200',
            'depart_date' => 'required|date|after_or_equal:today',
            'return_date' => 'required|date|after_or_equal:depart_date',
            'depart_time' => 'nullable|date_format:H:i',
            'return_time' => 'nullable|date_format:H:i',
        ]);

        $service = new ExeatService();
        $user = auth('student_portal')->user();
        $exeat = $service->createRequest($data, $student, $user, 'student_portal');

        return redirect()->route('student.exeat.show', $exeat)->with('success', 'Exeat request submitted. Your guardian has been notified.');
    }

    public function show(ExeatRequest $exeat): View
    {
        $student = $this->getStudent();
        if ($exeat->student_id !== $student->id) abort(403);

        return view('student.exeat.show', compact('student', 'exeat'));
    }
}
