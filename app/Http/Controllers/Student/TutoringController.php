<?php

namespace App\Http\Controllers\Student;

use App\Models\Subject;
use App\Models\TutoringRequest;
use App\Models\TutoringResponse;
use Illuminate\Http\Request;

class TutoringController extends BaseStudentPortalController
{
    public function index(Request $request)
    {
        $student = $this->getStudent();

        $myRequests = TutoringRequest::where('student_id', $student->id)
            ->with('subject', 'responses')
            ->latest()
            ->get();

        // Open requests from other students this student can help with
        $openRequests = TutoringRequest::where('status', 'open')
            ->where('student_id', '!=', $student->id)
            ->with('student', 'subject')
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->latest()
            ->paginate(12);

        $subjects = Subject::select('id', 'name')->orderBy('name')->get();

        return view('student.tutoring.index', compact('student', 'myRequests', 'openRequests', 'subjects'));
    }

    public function create()
    {
        $student = $this->getStudent();
        $subjects = Subject::select('id', 'name')->orderBy('name')->get();

        return view('student.tutoring.create', compact('student', 'subjects'));
    }

    public function store(Request $request)
    {
        $student = $this->getStudent();
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:2000',
            'preferred_time' => 'nullable|string|max:100',
        ]);
        $data['student_id'] = $student->id;
        $data['school_id'] = $student->school_id;

        TutoringRequest::create($data);

        return redirect()->route('student.tutoring')->with('success', 'Help request posted. Classmates can now respond.');
    }

    public function show(TutoringRequest $tutoringRequest)
    {
        $student = $this->getStudent();
        $tutoringRequest->load('student', 'subject', 'responses.tutor');

        $myResponse = TutoringResponse::where('tutoring_request_id', $tutoringRequest->id)
            ->where('tutor_student_id', $student->id)
            ->first();

        return view('student.tutoring.show', ['student' => $student, 'request' => $tutoringRequest, 'myResponse' => $myResponse]);
    }

    public function respond(Request $request, TutoringRequest $tutoringRequest)
    {
        $student = $this->getStudent();
        abort_if($tutoringRequest->student_id === $student->id, 403, 'Cannot respond to your own request.');
        abort_unless($tutoringRequest->isOpen(), 422, 'This request is no longer open.');

        $data = $request->validate([
            'message' => 'required|string|max:1000',
            'available_times' => 'nullable|string|max:500',
        ]);

        TutoringResponse::updateOrCreate(
            ['tutoring_request_id' => $tutoringRequest->id, 'tutor_student_id' => $student->id],
            $data
        );

        return back()->with('success', 'Your offer to help has been sent.');
    }

    public function acceptResponse(TutoringRequest $tutoringRequest, TutoringResponse $response)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($tutoringRequest, $student);

        $response->update(['status' => 'accepted']);
        $tutoringRequest->update([
            'status' => 'matched',
            'matched_tutor_id' => $response->tutor_student_id,
        ]);

        // Decline all other responses
        TutoringResponse::where('tutoring_request_id', $tutoringRequest->id)
            ->where('id', '!=', $response->id)
            ->update(['status' => 'declined']);

        return back()->with('success', 'Tutor matched! You can now coordinate directly.');
    }

    public function close(TutoringRequest $tutoringRequest)
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($tutoringRequest, $student);

        $tutoringRequest->update(['status' => 'closed', 'closed_at' => now()]);

        return redirect()->route('student.tutoring')->with('success', 'Request closed.');
    }
}
