<?php

namespace App\Http\Controllers\Student;

use App\Models\AlumniMentor;
use App\Models\MentorshipRequest;
use App\Services\AlumniMentorshipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Students find approved alumni mentors and ask for mentoring. */
class MentorController extends BaseStudentPortalController
{
    public function __construct(private AlumniMentorshipService $mentoring) {}

    public function index(Request $request): View
    {
        $student = $this->getStudent();
        $field   = in_array($request->query('field'), config('school-erp.alumni.industries', []), true) ? $request->query('field') : null;

        $mentors = AlumniMentor::visibleToStudents()
            ->with('alumni:id,full_name,graduation_year,job_title,employer,program')
            ->withCount(['requests as active_count' => fn ($q) => $q->where('status', 'accepted')])
            ->when($field, fn ($q) => $q->whereJsonContains('fields', $field))
            ->latest('reviewed_at')
            ->paginate(18)->withQueryString();

        $mine = MentorshipRequest::where('student_id', $student->id)
            ->with('mentor.alumni:id,full_name,graduation_year,phone_number,email')
            ->latest()->get();

        return view('student.mentors.index', [
            'student'  => $student,
            'mentors'  => $mentors,
            'mine'     => $mine,
            'openIds'  => $mine->whereIn('status', MentorshipRequest::OPEN_STATUSES)->pluck('alumni_mentor_id')->all(),
            'field'    => $field,
            'fields'   => config('school-erp.alumni.industries', []),
            'service'  => $this->mentoring,
        ]);
    }

    public function store(Request $request, AlumniMentor $mentor): RedirectResponse
    {
        $student = $this->getStudent();

        $data = $request->validate([
            'topic'   => 'required|string|max:100',
            'message' => 'required|string|min:20|max:1000',
        ], ['message.min' => 'Tell the mentor a little about yourself and what you would like help with (at least 20 characters).']);

        $this->mentoring->request($student, $mentor, $data['topic'], $data['message']);

        return back()->with('success', 'Request sent. You will see the mentor\'s answer here.');
    }

    public function cancel(MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $student = $this->getStudent();
        $this->authorizeStudentOwner($mentorshipRequest, $student);

        $this->mentoring->close($mentorshipRequest);

        return back()->with('success', $mentorshipRequest->status === 'cancelled' ? 'Request cancelled.' : 'Mentorship ended.');
    }
}
