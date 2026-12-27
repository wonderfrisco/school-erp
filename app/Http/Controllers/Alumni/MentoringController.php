<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\MentorshipRequest;
use App\Models\School;
use App\Services\AlumniMentorshipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MentoringController extends Controller
{
    public function __construct(private AlumniMentorshipService $mentoring) {}

    public function index(Request $request, School $school): View
    {
        $alumni = $this->alumni($request);
        $mentor = $alumni->mentor;

        return view('alumni.mentoring', [
            'school'   => $school,
            'alumni'   => $alumni,
            'mentor'   => $mentor,
            'pending'  => $mentor ? $mentor->requests()->where('status', 'pending')->with('student.class:id,name')->oldest()->get() : collect(),
            'active'   => $mentor ? $mentor->requests()->where('status', 'accepted')->with('student.class:id,name')->latest('responded_at')->get() : collect(),
            'past'     => $mentor ? $mentor->requests()->whereIn('status', ['declined', 'cancelled', 'closed'])->with('student.class:id,name')->latest()->limit(10)->get() : collect(),
            'fields'   => config('school-erp.alumni.industries', []),
        ]);
    }

    public function save(Request $request, School $school): RedirectResponse
    {
        $alumni = $this->alumni($request);

        $data = $request->validate([
            'fields'       => 'required|array|min:1|max:5',
            'fields.*'     => ['string', Rule::in(config('school-erp.alumni.industries', []))],
            'headline'     => 'required|string|max:150',
            'about'        => 'nullable|string|max:2000',
            'max_mentees'  => 'required|integer|min:1|max:10',
            'share_phone'  => 'nullable|boolean',
            'share_email'  => 'nullable|boolean',
            'is_accepting' => 'nullable|boolean',
        ]);

        if (! $request->boolean('share_phone') && ! ($request->boolean('share_email') && $alumni->email)) {
            return back()->withInput()->withErrors(['share_email' => 'Share at least one way for students you accept to reach you (an email needs to be on your profile).']);
        }

        $mentor = $this->mentoring->saveProfile($alumni, [
            'fields'       => $data['fields'],
            'headline'     => $data['headline'],
            'about'        => $data['about'] ?? null,
            'max_mentees'  => $data['max_mentees'],
            'share_phone'  => $request->boolean('share_phone'),
            'share_email'  => $request->boolean('share_email'),
            'is_accepting' => $request->boolean('is_accepting'),
        ]);

        return back()->with('success', $mentor->status === 'pending'
            ? 'Saved. The school will check your mentor profile before students can see it.'
            : 'Mentor profile saved.');
    }

    public function respond(Request $request, School $school, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $this->assertMine($request, $mentorshipRequest);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'decline'])],
            'reply'    => 'nullable|string|max:500',
        ]);

        $this->mentoring->respond($mentorshipRequest, $data['decision'] === 'accept', $data['reply'] ?? null);

        return back()->with('success', $data['decision'] === 'accept'
            ? 'Accepted. The student can now see the contact details you chose to share.'
            : 'Request declined.');
    }

    public function end(Request $request, School $school, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $this->assertMine($request, $mentorshipRequest);
        abort_unless($mentorshipRequest->status === 'accepted', 404);

        $this->mentoring->close($mentorshipRequest);

        return back()->with('success', 'Mentorship ended.');
    }

    private function assertMine(Request $request, MentorshipRequest $mentorshipRequest): void
    {
        abort_unless($mentorshipRequest->mentor?->alumni_id === $this->alumni($request)->id, 404);
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }
}
