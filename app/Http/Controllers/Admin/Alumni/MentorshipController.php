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

    /** A request waiting this many days for the mentor counts as stale. */
    private const STALE_DAYS = 7;

    public function index(Request $request): View
    {
        $this->authorize('manage_alumni');

        $status = $request->query('status', 'pending');
        $status = array_key_exists($status, AlumniMentor::STATUSES) ? $status : 'pending';
        $q      = trim((string) $request->query('q', ''));
        $field  = (string) $request->query('field', '');
        $req    = in_array($request->query('req'), ['open', 'stale', 'all'], true) ? $request->query('req') : 'open';

        $counts = AlumniMentor::query()->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');

        $mentors = AlumniMentor::where('status', $status)
            ->with('alumni:id,full_name,graduation_year,phone_number,email,job_title,employer,profile_photo', 'reviewer:id,name')
            ->withCount(['requests as active_count' => fn ($w) => $w->where('status', 'accepted')])
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('headline', 'like', "%{$q}%")
                ->orWhereHas('alumni', fn ($a) => $a->where('full_name', 'like', "%{$q}%")->orWhere('employer', 'like', "%{$q}%"))))
            ->when($field !== '', fn ($w) => $w->whereJsonContains('fields', $field))
            ->latest('updated_at')->paginate(20)->withQueryString();

        // Approved mentors, for capacity, field coverage and the leaderboard.
        $approved = AlumniMentor::where('status', 'approved')
            ->with('alumni:id,full_name,graduation_year,status')
            ->withCount(['requests as active_count' => fn ($w) => $w->where('status', 'accepted'),
                         'requests as helped_count' => fn ($w) => $w->whereIn('status', ['accepted', 'closed'])])
            ->get();
        $live = $approved->filter(fn ($m) => $m->alumni?->status === 'active');

        $reqCounts = MentorshipRequest::query()->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');
        $staleQ    = fn () => MentorshipRequest::where('status', 'pending')->where('created_at', '<', now()->subDays(self::STALE_DAYS));
        $answered  = ($reqCounts['accepted'] ?? 0) + ($reqCounts['closed'] ?? 0) + ($reqCounts['declined'] ?? 0);

        $fieldCounts = $live->flatMap(fn ($m) => $m->fields ?? [])->countBy()->sortDesc();

        $stats = [
            'approved'   => $live->count(),
            'accepting'  => $live->where('is_accepting', true)->count(),
            'pending'    => (int) ($counts['pending'] ?? 0),
            'active'     => (int) ($reqCounts['accepted'] ?? 0),
            'waiting'    => (int) ($reqCounts['pending'] ?? 0),
            'stale'      => $staleQ()->count(),
            'capacity'   => (int) $live->where('is_accepting', true)->sum('max_mentees'),
            'places'     => (int) $live->where('is_accepting', true)->sum(fn ($m) => max(0, $m->max_mentees - $m->active_count)),
            'full'       => $live->where('is_accepting', true)->filter(fn ($m) => $m->active_count >= $m->max_mentees)->count(),
            'accept_pct' => $answered ? (int) round((($reqCounts['accepted'] ?? 0) + ($reqCounts['closed'] ?? 0)) / $answered * 100) : null,
            'helped'     => (int) (($reqCounts['accepted'] ?? 0) + ($reqCounts['closed'] ?? 0)),
        ];

        $requests = MentorshipRequest::with(['mentor.alumni:id,full_name,graduation_year', 'student:id,full_name,class_id', 'student.class:id,name'])
            ->when($req === 'open', fn ($w) => $w->whereIn('status', MentorshipRequest::OPEN_STATUSES))
            ->when($req === 'stale', fn ($w) => $w->where('status', 'pending')->where('created_at', '<', now()->subDays(self::STALE_DAYS)))
            ->latest()->limit(30)->get();

        return view('admin.alumni.mentorship.index', [
            'status'      => $status,
            'counts'      => $counts,
            'mentors'     => $mentors,
            'q'           => $q,
            'field'       => $field,
            'req'         => $req,
            'requests'    => $requests,
            'reqCounts'   => $reqCounts,
            'stats'       => $stats,
            'fieldCounts' => $fieldCounts,
            'topMentors'  => $live->where('helped_count', '>', 0)->sortByDesc('helped_count')->take(5)->values(),
            'staleDays'   => self::STALE_DAYS,
            'fields'      => config('school-erp.alumni.industries', []),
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
