<?php

namespace App\Http\Controllers\Admin\Alumni;

use App\Http\Controllers\Controller;
use App\Models\AlumniMentor;
use App\Models\MentorshipRequest;
use App\Services\AlumniMentorshipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Staff approve mentors and keep an eye on mentoring between alumni and students. */
class MentorshipController extends Controller
{
    public function __construct(private AlumniMentorshipService $mentoring) {}

    public function index(Request $request): View
    {
        $this->authorize('manage_alumni');

        $status = $request->query('status', 'pending');
        $status = array_key_exists($status, AlumniMentor::STATUSES) ? $status : 'pending';

        $counts = AlumniMentor::query()->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');

        return view('admin.alumni.mentorship.index', [
            'status'   => $status,
            'counts'   => $counts,
            'mentors'  => AlumniMentor::where('status', $status)
                              ->with('alumni:id,full_name,graduation_year,phone_number,email,job_title,employer', 'reviewer:id,name')
                              ->withCount(['requests as active_count' => fn ($q) => $q->where('status', 'accepted')])
                              ->latest('updated_at')->paginate(20)->withQueryString(),
            'requests' => MentorshipRequest::with(['mentor.alumni:id,full_name,graduation_year', 'student:id,full_name,class_id', 'student.class:id,name'])
                              ->latest()->limit(30)->get(),
            'fields'   => config('school-erp.alumni.industries', []),
        ]);
    }

    public function review(Request $request, AlumniMentor $mentor): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'suspended'])],
            'note'   => 'nullable|string|max:255|required_if:status,rejected',
        ], ['note.required_if' => 'Give a reason so the alumnus knows what to change.']);

        $this->mentoring->review($mentor, $data['status'], $data['note'] ?? null, $request->user());

        $name = $mentor->alumni?->full_name ?? 'Mentor';

        return back()->with('success', match ($data['status']) {
            'approved'  => "{$name} is now visible to students as a mentor.",
            'rejected'  => "{$name}'s mentor profile was not approved.",
            'suspended' => "{$name} has been suspended and their open mentoring has been ended.",
        });
    }

    public function closeRequest(Request $request, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $this->authorize('manage_alumni');

        $this->mentoring->close($mentorshipRequest, $request->user());

        return back()->with('success', 'Mentoring request ended.');
    }
}
