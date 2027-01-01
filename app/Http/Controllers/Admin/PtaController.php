<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{PtaMember, PtaMeeting, PtaMeetingAttendance, PtaResolution, PtaDue, PtaExpense, PtaProject, PtaProjectUpdate, PtaCommittee, PtaBudget, PtaDonation, SchoolEvent, Term, User};
use App\Services\PtaAttendanceService;
use App\Services\PtaAudienceService;
use App\Services\PtaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PtaController extends Controller
{
    public function __construct(private PtaService $ptaService)
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->canAny(['manage_pta', 'view_pta'])) abort(403);
            return $next($request);
        });
    }
    // ── Dashboard ────────────────────────────────────────────────────
    public function index(): View
    {
        $schoolId = auth()->user()->school_id;
        $totalMembers = PtaMember::where('status', 'active')->count();
        $order = array_keys(PtaMember::ROLES);
        $executives = PtaMember::where('status', 'active')->where('role', '!=', 'member')->with('user:id,name,phone')->get()
            ->sortBy(fn ($m) => array_search($m->role, $order, true))->values();

        $upcoming = PtaMeeting::where('meeting_date', '>=', today())->whereIn('status', ['scheduled', 'ongoing'])->orderBy('meeting_date')
            ->withCount(['attendances', 'attendances as rsvp_yes_count' => fn ($q) => $q->where('rsvp_status', 'yes')])->limit(3)->get();
        $nextMeeting = $upcoming->first();
        $recentMeeting = PtaMeeting::where('status', 'completed')->orderByDesc('meeting_date')
            ->withCount(['attendances', 'attendances as attended_count' => fn ($q) => $q->where('attended', true)])->first();

        $duesIncome = (float) PtaDue::sum('paid_amount');
        $duesTarget = (float) PtaDue::sum('amount');
        $duesPct = $duesTarget > 0 ? (int) round($duesIncome / $duesTarget * 100) : 0;
        $owingCount = PtaDue::whereIn('status', ['unpaid', 'partial'])->distinct()->count('member_id');
        $owingAmount = max(0, $duesTarget - $duesIncome);
        $donationsTotal = (float) PtaDonation::sum('amount');
        $expenses = (float) PtaExpense::where('approval_status', '!=', 'rejected')->sum('amount');
        $balance = $duesIncome + $donationsTotal - $expenses;

        $activeProjects = PtaProject::where('status', 'active')->count();
        // Resolutions have no school_id: scope them through their meeting
        $pendingResolutions = PtaResolution::whereHas('meeting')->where('status', 'pending')->count();
        $overdueResolutions = PtaResolution::whereHas('meeting')->whereNotNull('deadline')->where('deadline', '<', today())
            ->where('status', '!=', 'completed')->count();
        $pendingExpenses = PtaExpense::where('approval_status', 'pending')->count();
        $pendingBudgets = PtaBudget::where('status', 'proposed')->count();
        $overBudget = PtaProject::whereIn('status', ['approved', 'active'])->where('budget', '>', 0)->whereColumn('spent', '>', 'budget')->get(['id', 'name', 'budget', 'spent']);
        $noPhone = PtaMember::where('status', 'active')->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->whereNull('phone')->orWhere('phone', '')))->count();
        $notEnrolled = $this->guardiansNotEnrolled($schoolId);

        $trend = $this->moneyTrend();
        $attendanceTrend = PtaMeeting::where('status', 'completed')->orderByDesc('meeting_date')
            ->withCount(['attendances', 'attendances as attended_count' => fn ($q) => $q->where('attended', true)])
            ->limit(6)->get()->reverse()->values();
        $activity = $this->recentActivity();

        return view('admin.pta.index', compact(
            'totalMembers', 'executives', 'nextMeeting', 'upcoming', 'recentMeeting',
            'duesIncome', 'duesTarget', 'duesPct', 'owingCount', 'owingAmount', 'donationsTotal', 'expenses', 'balance',
            'activeProjects', 'pendingResolutions', 'overdueResolutions', 'pendingExpenses', 'pendingBudgets', 'overBudget',
            'noPhone', 'notEnrolled', 'trend', 'attendanceTrend', 'activity'
        ));
    }

    /** Money in (dues by last payment month, donations) and out (expenses) for the last six months. */
    private function moneyTrend(int $months = 6): \Illuminate\Support\Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $key = fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m');
        $dues = PtaDue::where('payment_date', '>=', $start)->where('paid_amount', '>', 0)->get(['payment_date', 'paid_amount'])
            ->groupBy(fn ($r) => $key($r->payment_date))->map->sum('paid_amount');
        $gifts = PtaDonation::where('donation_date', '>=', $start)->get(['donation_date', 'amount'])
            ->groupBy(fn ($r) => $key($r->donation_date))->map->sum('amount');
        $spent = PtaExpense::where('expense_date', '>=', $start)->where('approval_status', '!=', 'rejected')->get(['expense_date', 'amount'])
            ->groupBy(fn ($r) => $key($r->expense_date))->map->sum('amount');

        return collect(range(0, $months - 1))->map(function ($i) use ($start, $dues, $gifts, $spent) {
            $m = $start->copy()->addMonths($i);
            $k = $m->format('Y-m');
            return [
                'label' => $m->format('M'), 'full' => $m->format('F Y'), 'now' => $m->isSameMonth(now()),
                'dues' => (float) ($dues[$k] ?? 0), 'gifts' => (float) ($gifts[$k] ?? 0),
                'in' => (float) ($dues[$k] ?? 0) + (float) ($gifts[$k] ?? 0), 'out' => (float) ($spent[$k] ?? 0),
            ];
        });
    }

    /** The latest payments, gifts, spending and meetings, newest first. */
    private function recentActivity(int $limit = 8): \Illuminate\Support\Collection
    {
        $items = collect();
        PtaDue::where('paid_amount', '>', 0)->whereNotNull('payment_date')->with('member.user:id,name')->latest('updated_at')->limit($limit)->get()
            ->each(fn ($d) => $items->push(['type' => 'dues', 'who' => $d->member?->user?->name ?? 'A member', 'what' => 'paid dues', 'amount' => (float) $d->paid_amount, 'at' => $d->updated_at, 'url' => route('admin.pta.finance')]));
        PtaDonation::latest('created_at')->limit($limit)->get()
            ->each(fn ($d) => $items->push(['type' => 'gift', 'who' => $d->donor_name, 'what' => 'donated' . ($d->purpose ? ' for ' . $d->purpose : ''), 'amount' => (float) $d->amount, 'at' => $d->created_at, 'url' => route('admin.pta.donations')]));
        PtaExpense::latest('created_at')->limit($limit)->get()
            ->each(fn ($e) => $items->push(['type' => 'spend', 'who' => $e->category, 'what' => $e->approval_status === 'pending' ? 'expense waiting for approval' : 'expense recorded', 'amount' => (float) $e->amount, 'at' => $e->created_at, 'url' => route('admin.pta.finance')]));
        PtaMeeting::latest('created_at')->limit(4)->get()
            ->each(fn ($m) => $items->push(['type' => 'meeting', 'who' => $m->title, 'what' => 'meeting scheduled for ' . $m->meeting_date->format('j M'), 'amount' => null, 'at' => $m->created_at, 'url' => route('admin.pta.meetings.show', $m)]));

        return $items->filter(fn ($i) => $i['at'])->sortByDesc('at')->take($limit)->values();
    }

    /**
     * Accounts that may be PTA members: the first (primary) guardian of a current
     * student. One per family, so members never outnumber students.
     */
    private function firstGuardianUsers(int $schoolId)
    {
        return DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('guardians.school_id', $schoolId)
            ->where('guardians.priority', 'primary')
            ->where('students.is_active', true)
            ->whereNotNull('guardians.user_id')
            ->select('guardians.user_id');
    }

    /** First guardians of current students who are not PTA members yet (no account, or an account not enrolled). */
    private function guardiansNotEnrolled(int $schoolId): int
    {
        return DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('guardians.school_id', $schoolId)
            ->where('guardians.priority', 'primary')
            ->where('students.is_active', true)
            ->where(fn ($w) => $w->whereNull('guardians.user_id')
                ->orWhereNotIn('guardians.user_id', DB::table('pta_members')->where('school_id', $schoolId)->select('user_id')))
            ->distinct()
            ->count('guardians.phone_number');
    }

    // ── Members ─────────────────────────────────────────────────────
    /** Filters on the Members page (and its export) beyond search, role and status. */
    public const MEMBER_FILTERS = ['form', 'class', 'board', 'house', 'programme', 'kids', 'dues', 'came'];

    /**
     * The member list for the Members page and its export: search, role,
     * status, the quick views and the child / dues / attendance filters.
     */
    private function memberQuery(Request $request, PtaAudienceService $audience, ?string $view, int $schoolId)
    {
        $noPhone = fn ($u) => $u->where(fn ($w) => $w->whereNull('phone')->orWhere('phone', ''));
        $owing = fn ($d) => $d->whereIn('status', ['unpaid', 'partial']);
        $term = \App\Models\Term::where('is_active', true)->value('id');
        $came = fn ($a) => $a->where('attended', true)->whereHas('meeting', fn ($m) => $m->where('status', 'completed'));
        $child = array_filter([
            'levels' => $request->integer('form') ? [$request->integer('form')] : null,
            'classes' => $request->integer('class') ? [$request->integer('class')] : null,
            'status' => isset(PtaAudienceService::STATUSES[$request->query('board')]) ? [$request->query('board')] : null,
            'houses' => $request->integer('house') ? [$request->integer('house')] : null,
            'programs' => $request->integer('programme') ? [$request->integer('programme')] : null,
        ]);
        // current children per parent account
        $kids = DB::table('guardians as g')->join('students as s', 's.id', '=', 'g.student_id')
            ->whereColumn('g.user_id', 'pta_members.user_id')->where('s.is_active', true)->whereNull('s.deleted_at')
            ->selectRaw('COUNT(DISTINCT s.id)');

        return PtaMember::with('user:id,name,phone,email')
            ->when($request->role, fn($q, $r) => $q->where('role', $r))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            // Search matches the parent's name or phone, or the name of one of their children
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w
                ->whereHas('user', fn ($u) => $u->where(fn ($x) => $x->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
                ->orWhereIn('user_id', DB::table('guardians')->join('students', 'students.id', '=', 'guardians.student_id')
                    ->where('guardians.school_id', $schoolId)->whereNotNull('guardians.user_id')
                    ->where('students.full_name', 'like', "%{$s}%")->select('guardians.user_id'))))
            ->when($view === 'exec', fn ($q) => $q->where('role', '!=', 'member'))
            ->when($view === 'owing', fn ($q) => $q->whereHas('dues', $owing))
            ->when($view === 'nophone', fn ($q) => $q->whereHas('user', $noPhone))
            ->when($child, fn ($q) => $audience->whereChild($q, $child))
            ->when($request->query('kids') === '1', fn ($q) => $q->where($kids, '=', 1))
            ->when($request->query('kids') === '2', fn ($q) => $q->where($kids, '>=', 2))
            ->when($request->query('dues') === 'owing', fn ($q) => $q->whereHas('dues', $owing))
            ->when($request->query('dues') === 'paid', fn ($q) => $q->whereHas('dues')->whereDoesntHave('dues', $owing))
            ->when($request->query('dues') === 'unbilled', fn ($q) => $q->whereDoesntHave('dues', fn ($d) => $d->when($term, fn ($x) => $x->where('term_id', $term))))
            ->when($request->query('came') === 'yes', fn ($q) => $q->whereHas('attendances', $came))
            ->when($request->query('came') === 'never', fn ($q) => $q->whereDoesntHave('attendances', $came));
    }

    public function members(Request $request, PtaAudienceService $audience): View
    {
        $schoolId = auth()->user()->school_id;
        $view = in_array($request->query('view'), ['exec', 'owing', 'nophone'], true) ? $request->query('view') : null;
        $noPhone = fn ($u) => $u->where(fn ($w) => $w->whereNull('phone')->orWhere('phone', ''));

        $members = $this->memberQuery($request, $audience, $view, $schoolId)
            // officers first, in rank order (CASE works on MySQL and SQLite alike)
            ->orderByRaw("CASE role WHEN 'chairman' THEN 1 WHEN 'vice_chairman' THEN 2 WHEN 'secretary' THEN 3 WHEN 'treasurer' THEN 4 WHEN 'financial_secretary' THEN 5 WHEN 'organizer' THEN 6 ELSE 7 END")
            ->paginate(30)
            ->withQueryString();

        // Load guardian details for each member
        $guardianData = DB::table('guardians')
            ->whereIn('user_id', $members->pluck('user_id')->filter())
            ->select('user_id', 'phone_number', 'occupation')
            ->get()
            ->keyBy('user_id');

        // Per-member figures for the rows on this page only
        $ids = $members->pluck('id');
        $owing = PtaDue::whereIn('member_id', $ids)->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('member_id, SUM(amount - paid_amount) as bal')->groupBy('member_id')->pluck('bal', 'member_id');
        $attendance = PtaMeetingAttendance::whereIn('member_id', $ids)
            ->whereHas('meeting', fn ($q) => $q->where('status', 'completed'))
            ->selectRaw('member_id, COUNT(*) as total, SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as came')
            ->groupBy('member_id')->get()->keyBy('member_id');
        $children = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereIn('guardians.user_id', $members->pluck('user_id')->filter())
            ->where('students.is_active', true)
            ->select('guardians.user_id', 'students.id', 'students.full_name', 'classes.name as class_name')
            ->get()->groupBy('user_id')->map(fn ($rows) => $rows->unique('id')->values());

        $parents = User::where('role', 'parent')->where('is_active', true)
            ->whereIn('id', $this->firstGuardianUsers($schoolId))
            ->whereNotIn('id', PtaMember::select('user_id'))
            ->orderBy('name')->get(['id', 'name', 'phone']);

        $totalActive = PtaMember::where('status', 'active')->count();
        $totalInactive = PtaMember::where('status', '!=', 'active')->count();
        $executives = PtaMember::where('status', 'active')->where('role', '!=', 'member')->count();
        $owingMembers = PtaMember::whereHas('dues', fn ($d) => $d->whereIn('status', ['unpaid', 'partial']))->count();
        $noPhoneCount = PtaMember::where('status', 'active')->whereHas('user', $noPhone)->count();
        $guardiansWithoutAccount = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('guardians.school_id', $schoolId)
            ->where('students.is_active', true)
            ->where('guardians.priority', 'primary')
            ->whereNull('guardians.user_id')
            ->distinct('guardians.phone_number')
            ->count();
        $notEnrolled = $this->guardiansNotEnrolled($schoolId);

        return view('admin.pta.members', compact('members', 'parents', 'totalActive', 'totalInactive', 'executives', 'guardiansWithoutAccount', 'guardianData',
            'owing', 'attendance', 'children', 'owingMembers', 'noPhoneCount', 'notEnrolled', 'view')
            + ['filterOptions' => $audience->options()]);
    }

    /** Profile panel for one member: children (with the other parents), dues, attendance and gifts. */
    public function memberProfile(PtaMember $member): View
    {
        $member->load('user:id,name,phone,email');
        $schoolId = $member->school_id;

        $kids = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->where('guardians.school_id', $schoolId)
            ->where('guardians.user_id', $member->user_id)
            ->select('students.id', 'students.full_name', 'students.is_active', 'classes.name as class_name', 'guardians.relationship')
            ->orderByDesc('students.is_active')->orderBy('students.full_name')
            ->get()->unique('id')->values();

        // The other guardian(s) on record for the same children. Only a child's first
        // guardian has an account, so these are contacts only (no account, not members).
        $others = DB::table('guardians')
            ->whereIn('student_id', $kids->pluck('id'))
            ->where(fn ($w) => $w->whereNull('user_id')->orWhere('user_id', '!=', $member->user_id))
            ->orderByRaw("priority = 'primary' desc")
            ->get(['student_id', 'name', 'relationship', 'phone_number', 'priority'])
            ->groupBy('student_id');

        $dues = PtaDue::with('term:id,name')->where('member_id', $member->id)->orderByDesc('created_at')->get();
        $attendance = PtaMeetingAttendance::where('member_id', $member->id)
            ->whereHas('meeting', fn ($q) => $q->where('status', 'completed'))
            ->with('meeting:id,title,meeting_date,start_time')
            ->get()->sortByDesc(fn ($a) => $a->meeting?->meeting_date)->values();
        $gifts = PtaDonation::where('member_id', $member->id)->orderByDesc('donation_date')->get();
        $guardian = DB::table('guardians')->where('user_id', $member->user_id)->whereNotNull('occupation')->value('occupation');

        return view('admin.pta._member-profile', compact('member', 'kids', 'others', 'dues', 'attendance', 'gifts', 'guardian'));
    }

    public function searchMembers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $members = PtaMember::query()
            ->join('users', 'users.id', '=', 'pta_members.user_id')
            ->where('pta_members.status', 'active')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('users.name', 'like', "%{$q}%")->orWhere('users.phone', 'like', "%{$q}%")))
            ->orderByRaw("CASE WHEN pta_members.role = 'member' THEN 1 ELSE 0 END")
            ->orderBy('users.name')
            ->limit(20)
            ->get(['pta_members.id', 'pta_members.role', 'users.name', 'users.phone']);

        return response()->json($members->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'phone' => $m->phone,
            'role' => $m->role === 'member' ? null : (PtaMember::ROLES[$m->role] ?? $m->role),
        ]));
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', function ($attr, $value, $fail) {
                if (! $this->firstGuardianUsers(auth()->user()->school_id)->where('guardians.user_id', $value)->exists()) {
                    $fail('Only the first guardian of a current student can be a PTA member (one per family).');
                }
            }],
            'role' => 'required|in:' . implode(',', array_keys(PtaMember::ROLES)),
            'occupation' => 'nullable|string|max:100',
            'workplace' => 'nullable|string|max:100',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['joined_at'] = now();
        PtaMember::updateOrCreate(['school_id' => $data['school_id'], 'user_id' => $data['user_id']], $data);
        return back()->with('success', 'Member added.');
    }

    public function updateMember(Request $request, PtaMember $member)
    {
        $data = $request->validate([
            'role' => 'required|in:' . implode(',', array_keys(PtaMember::ROLES)),
            'status' => 'required|in:active,inactive,suspended',
            'occupation' => 'nullable|string|max:100',
            'workplace' => 'nullable|string|max:100',
        ]);
        $member->update($data);
        return back()->with('success', 'Member updated.');
    }

    public function destroyMember(PtaMember $member)
    {
        $member->delete();
        return back()->with('success', 'Member removed.');
    }

    // ── Meetings ────────────────────────────────────────────────────
    public function meetings(): View
    {
        $counts = ['attendances', 'resolutions',
            'attendances as attended_count' => fn ($q) => $q->where('attended', true),
            'attendances as rsvp_yes_count' => fn ($q) => $q->where('rsvp_status', 'yes')];
        $isUpcoming = fn ($q) => $q->where('meeting_date', '>=', today())->whereIn('status', ['scheduled', 'ongoing']);

        $upcoming = PtaMeeting::withCount($counts)->where($isUpcoming)->orderBy('meeting_date')->get();
        $meetings = PtaMeeting::withCount($counts)->whereNotIn('id', $upcoming->pluck('id'))
            ->orderByDesc('meeting_date')->paginate(15);

        $held = PtaMeeting::where('status', 'completed')->where('meeting_date', '>=', now()->subYear())
            ->withCount(['attendances', 'attendances as attended_count' => fn ($q) => $q->where('attended', true)])->get();
        $stats = [
            'held_year' => PtaMeeting::where('status', 'completed')->whereYear('meeting_date', now()->year)->count(),
            'avg_attendance' => $held->sum('attendances_count') > 0 ? (int) round($held->sum('attended_count') / $held->sum('attendances_count') * 100) : null,
            'quorum_met' => $held->where('quorum_met', true)->count(),
            'held_12m' => $held->count(),
            'passed' => PtaResolution::whereHas('meeting', fn ($q) => $q->whereYear('meeting_date', now()->year))->where('result', 'passed')->count(),
            'active_members' => PtaMember::where('status', 'active')->count(),
        ];

        $audience = app(PtaAudienceService::class);
        $audienceOptions = $audience->options();
        $describe = fn (PtaMeeting $m) => $audience->describe($m->audience, $audienceOptions);
        $school = current_school();
        $defaults = ['quorum' => $school->ptaQuorumPercent(), 'base' => $school->ptaQuorumBase(), 'auto_reminders' => $school->ptaAutoReminders()];

        return view('admin.pta.meetings', compact('meetings', 'upcoming', 'stats', 'audienceOptions', 'describe', 'defaults'));
    }

    /** Live count for the "Who's invited" picker; with a meeting, also who joins and leaves its list. */
    public function audiencePreview(Request $request, PtaAudienceService $audience, PtaAttendanceService $attendance)
    {
        $groups = $audience->normalize((array) $request->input('audience', []));
        $out = $audience->preview(auth()->user()->school_id, $groups) + ['label' => $audience->describe($groups)];
        if ($request->filled('meeting') && ($meeting = PtaMeeting::find($request->integer('meeting')))) {
            $out['diff'] = $attendance->audienceDiff($meeting, $groups);
        }

        return response()->json($out);
    }

    /** Change who an upcoming meeting invites; optionally text the parents just added. */
    public function updateAudience(Request $request, PtaMeeting $meeting, PtaAudienceService $audience, PtaAttendanceService $attendance, PtaService $pta)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        if (in_array($meeting->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'This meeting is '.$meeting->status.', so its guest list can no longer change.');
        }
        $groups = $audience->normalize((array) $request->input('audience', []));
        if ($groups !== null && $audience->members($meeting->school_id, $groups)->doesntExist()) {
            return back()->with('error', 'Nobody matches those groups. Pick other groups or invite all parents.');
        }
        $result = $attendance->changeAudience($meeting, $groups);

        $texted = 0;
        if ($request->boolean('notify') && $result['added']) {
            $texted = $pta->sendMeetingReminder($meeting, current_school(), null, $result['added']);
        }

        return back()->with('success', 'Guest list updated: '.$audience->describe($groups).'. '
            .number_format(count($result['added'])).' added, '.number_format($result['removed']).' removed.'
            .($texted ? ' '.number_format($texted).' new parents are being texted their invitation.' : ''));
    }

    /**
     * Edit an upcoming meeting: details, guest list and quorum. Replies, codes
     * and check-ins are kept. Moving the date, time or venue can text everyone
     * on the list and ask parents who said yes to confirm again; a new date
     * starts the automatic reminders again.
     */
    public function updateDetails(Request $request, PtaMeeting $meeting, PtaAudienceService $audience, PtaAttendanceService $attendance, PtaService $pta)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        if (! $meeting->isEditable()) {
            return back()->with('error', 'This meeting is '.$meeting->status.'. Only its minutes, resolutions and status can change now.');
        }
        $data = $request->validate([   // stricter date and time rules than the schedule form, so they go first
            'meeting_date' => 'required|date|after_or_equal:today', 'end_time' => 'nullable|date_format:H:i|after:start_time',
            'quorum_percentage' => 'required|integer|min:1|max:100', 'notify' => 'nullable|boolean', 'reset_yes' => 'nullable|boolean',
        ] + $this->meetingRules());
        $groups = $this->pickedGroups($request, $audience, $meeting->school_id);
        $oldGroups = $audience->normalize($meeting->audience === null ? null : ['mode' => 'groups'] + $meeting->audience);
        $oldList = $audience->describe($meeting->audience);

        $before = $this->snapshot($meeting);
        $meeting->fill([
            'title' => $data['title'], 'type' => $data['type'], 'meeting_date' => $data['meeting_date'],
            'start_time' => $data['start_time'], 'end_time' => $data['end_time'] ?? null, 'venue' => $data['venue'] ?? null,
            'agenda' => $this->agendaLines($data['agenda'] ?? null), 'quorum_percentage' => $data['quorum_percentage'],
            'auto_reminders' => $request->boolean('auto_reminders'),
        ]);
        $after = $this->snapshot($meeting);
        $changes = $this->changeList($before, $after);

        $moved = array_intersect_key($before, array_flip(['date', 'start', 'end'])) !== array_intersect_key($after, array_flip(['date', 'start', 'end']));
        $whereChanged = $moved || $before['venue'] !== $after['venue'];
        if ($moved) {
            $meeting->reminders_sent = [];   // the reminders start again for the new date
        }

        $audienceChanged = $groups !== $oldGroups;
        $diff = DB::transaction(function () use ($meeting, $groups, $audienceChanged, $attendance) {
            $meeting->save();

            return $audienceChanged ? $attendance->changeAudience($meeting, $groups) : null;
        });
        if ($diff) {
            $changes[] = 'guest list '.$oldList.' → '.$audience->describe($groups).' (+'.count($diff['added']).', −'.$diff['removed'].')';
        }

        if ($whereChanged && $request->boolean('reset_yes')) {
            $asked = PtaMeetingAttendance::where('meeting_id', $meeting->id)->where('attended', false)
                ->whereIn('rsvp_status', ['yes', 'maybe'])->update(['rsvp_status' => 'pending', 'rsvp_responded_at' => null]);
            $changes[] = number_format($asked).' '.Str::plural('reply', $asked).' set back to “no reply”';
        }
        if ($whereChanged && $request->boolean('notify') && ($texted = $pta->sendMeetingChange($meeting->fresh(), current_school()))) {
            $changes[] = number_format($texted).' '.Str::plural('parent', $texted).' texted the change';
        }

        if (! $changes) {
            return back()->with('success', 'Nothing was changed.');
        }
        $meeting->update(['edit_log' => [...(array) $meeting->edit_log, ['at' => now()->toIso8601String(), 'by' => auth()->user()->name, 'changes' => $changes]]]);

        return back()->with('success', 'Meeting updated: '.implode('; ', $changes).'.');
    }

    /** Rules shared by the schedule and edit forms. */
    private function meetingRules(): array
    {
        return [
            'title' => 'required|string|max:150', 'type' => 'required|in:'.implode(',', array_keys(PtaMeeting::TYPES)),
            'meeting_date' => 'required|date', 'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i', 'venue' => 'nullable|string|max:150',
            'agenda' => 'nullable|string|max:5000', 'auto_reminders' => 'nullable|boolean',
            'audience' => 'nullable|array', 'audience.mode' => 'nullable|in:all,groups',
        ];
    }

    /**
     * The guest list picked on the form (null = all parents). validated() keeps only
     * audience.mode, so the groups are read from the request; normalize() cleans them.
     */
    private function pickedGroups(Request $request, PtaAudienceService $audience, int $schoolId): ?array
    {
        $groups = $audience->normalize((array) $request->input('audience', []) ?: null);
        if ($groups !== null && $audience->members($schoolId, $groups)->doesntExist()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['audience' => 'Nobody matches the groups you picked. Choose other groups or invite all parents.']);
        }

        return $groups;
    }

    /** One agenda item per line; null when there are none. */
    private function agendaLines(?string $text): ?array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)))) ?: null;
    }

    /** The details a parent would notice, in comparable form. */
    private function snapshot(PtaMeeting $m): array
    {
        $hm = fn (?string $t) => $t ? substr($t, 0, 5) : null;

        return [
            'title' => $m->title, 'type' => $m->type, 'date' => $m->meeting_date->toDateString(),
            'start' => $hm($m->start_time), 'end' => $hm($m->end_time), 'venue' => (string) $m->venue,
            'agenda' => $m->agendaItems(), 'quorum' => (int) $m->quorum_percentage, 'auto' => (bool) $m->auto_reminders,
        ];
    }

    /** Plain-words list of what changed between two snapshots, for the flash and the history. */
    private function changeList(array $b, array $a): array
    {
        $say = fn ($v) => $v === '' || $v === null ? 'none' : '“'.$v.'”';
        $type = fn ($t) => PtaMeeting::TYPES[$t] ?? $t;
        $time = fn ($s) => trim($s['start'].'-'.$s['end'], '-');

        return array_values(array_filter([
            $b['title'] !== $a['title'] ? 'title '.$say($b['title']).' → '.$say($a['title']) : null,
            $b['type'] !== $a['type'] ? 'type '.$type($b['type']).' → '.$type($a['type']) : null,
            $b['date'] !== $a['date'] ? 'date '.\Carbon\Carbon::parse($b['date'])->format('j M').' → '.\Carbon\Carbon::parse($a['date'])->format('j M') : null,
            $time($b) !== $time($a) ? 'time '.$time($b).' → '.$time($a) : null,
            $b['venue'] !== $a['venue'] ? 'venue '.$say($b['venue']).' → '.$say($a['venue']) : null,
            $b['agenda'] !== $a['agenda'] ? 'agenda updated' : null,
            $b['quorum'] !== $a['quorum'] ? 'quorum '.$b['quorum'].'% → '.$a['quorum'].'%' : null,
            $b['auto'] !== $a['auto'] ? 'automatic reminders '.($a['auto'] ? 'on' : 'off') : null,
        ]));
    }

    /** PTA → Settings: quorum and reminder defaults. */
    public function settings(): View
    {
        $school = current_school();

        return view('admin.pta.settings', [
            'quorum' => $school->ptaQuorumPercent(),
            'base' => $school->ptaQuorumBase(),
            'autoReminders' => $school->ptaAutoReminders(),
            'opts' => $school->ptaOptions(),
            'subaccount' => (string) $school->getSetting('pta_paystack_subaccount', ''),
            'fines' => $school->ptaFines(),
            'paystackReady' => app(\App\Services\PaymentGatewayService::class)->paystackSecret($school) !== '',
            'upcoming' => PtaMeeting::whereIn('status', ['scheduled', 'ongoing'])->where('meeting_date', '>=', today())->count(),
            'members' => PtaMember::where('status', 'active')->count(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        $data = $request->validate([
            'quorum_percent' => 'required|integer|min:1|max:100',
            'quorum_base' => 'required|in:general_all,invited',
            'auto_reminders' => 'nullable|boolean',
            'apply_upcoming' => 'nullable|boolean',
            'pta_paystack_subaccount' => ['nullable', 'string', 'max:40', 'regex:/^ACCT_[A-Za-z0-9]+$/'],
            'fine_absent' => 'nullable|numeric|min:0|max:100000',
            'fine_late' => 'nullable|numeric|min:0|max:100000',
            'late_after' => 'nullable|integer|min:1|max:600',
            'fine_types' => 'nullable|array',
            'fine_types.*' => 'in:'.implode(',', array_keys(PtaMeeting::TYPES)),
        ], ['pta_paystack_subaccount.regex' => 'A Paystack subaccount code looks like ACCT_xxxxxxxx. Copy it from your Paystack dashboard.']);
        $school = current_school();
        $school->setSetting('pta_paystack_subaccount', trim((string) ($data['pta_paystack_subaccount'] ?? '')));
        $school->setSetting('pta_quorum_percent', (string) $data['quorum_percent']);
        $school->setSetting('pta_quorum_base', $data['quorum_base']);
        $school->setSetting('pta_auto_reminders', $request->boolean('auto_reminders') ? '1' : '0');
        $school->setSetting('pta_fine_absent', (string) round((float) ($data['fine_absent'] ?? 0), 2));
        $school->setSetting('pta_fine_late', (string) round((float) ($data['fine_late'] ?? 0), 2));
        if (! empty($data['late_after'])) {
            $school->setSetting('pta_late_after', (string) $data['late_after']);
        }
        $school->setSetting('pta_fine_types', implode(',', $data['fine_types'] ?? []));
        $school->setSetting('pta_fine_excuse', $request->boolean('fine_excuse') ? '1' : '0');
        foreach (\App\Models\School::PTA_OPTIONS as $key) {
            $school->setSetting('pta_'.$key, $request->boolean($key) ? '1' : '0');
        }

        $moved = $request->boolean('apply_upcoming')
            ? PtaMeeting::whereIn('status', ['scheduled', 'ongoing'])->where('meeting_date', '>=', today())->update(['quorum_percentage' => $data['quorum_percent']])
            : 0;

        return back()->with('success', 'PTA settings saved.'.($moved ? ' '.$moved.' upcoming '.Str::plural('meeting', $moved).' now use a '.$data['quorum_percent'].'% quorum.' : ''));
    }

    public function storeMeeting(Request $request, PtaAudienceService $audience, PtaAttendanceService $attendance)
    {
        $data = $request->validate($this->meetingRules());
        $school = current_school();
        $data['audience'] = $groups = $this->pickedGroups($request, $audience, $school->id);
        $data['agenda'] = $this->agendaLines($data['agenda'] ?? null);
        $data['auto_reminders'] = $request->boolean('auto_reminders', $school->ptaAutoReminders());
        $data['quorum_percentage'] = $school->ptaQuorumPercent();
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        $meeting = PtaMeeting::create($data);
        $memberCount = count($attendance->syncRoster($meeting));

        \App\Services\NotificationService::sendToSchoolAdmins('pta_meeting', 'PTA Meeting Scheduled',
            "'{$meeting->title}' scheduled for " . $meeting->meeting_date->format('d M Y') . " at " . ($meeting->venue ?? 'TBD') . '.',
            ['priority' => 'info', 'module' => 'pta', 'icon' => 'info']);

        return redirect()->route('admin.pta.meetings.show', $meeting)->with('success', 'Meeting scheduled for ' . $audience->describe($groups) . ': ' . number_format($memberCount) . ' ' . Str::plural('parent', $memberCount) . ' on the list.'
            . ($meeting->auto_reminders ? ' Reminders with a personal RSVP link go out automatically 7 days, 2 days and on the morning before.' : ' Use "Send reminder" to text them.'));
    }

    public function showMeeting(PtaMeeting $meeting, PtaAttendanceService $attendance, PtaAudienceService $audience): View
    {
        $attendance->syncRoster($meeting);
        $meeting->load(['resolutions.assignee.user', 'creator']);

        $live = $attendance->stats($meeting);
        $stats = [
            'attended' => $live['present'], 'rsvp_yes' => $live['rsvp']['yes'], 'total' => $live['total'],
            'rsvp_no' => $live['rsvp']['no'], 'rsvp_maybe' => $live['rsvp']['maybe'],
            'active_members' => $live['active'], 'quorum_needed' => $live['quorum_needed'],
        ];
        $options = \App\Http\Controllers\Admin\PtaAttendanceController::filterOptions();
        $audienceOptions = $audience->options();
        $audienceLabel = $audience->describe($meeting->audience, $audienceOptions);
        $namedMembers = $audience->namedMembers($meeting->audience);
        $followUpDraft = $this->ptaService->absenteeDraft($meeting);
        $fines = app(\App\Services\PtaFineService::class)->plan($meeting);

        return view('admin.pta.meeting-detail', compact('meeting', 'stats', 'live', 'options', 'followUpDraft', 'audienceOptions', 'audienceLabel', 'namedMembers', 'fines'));
    }

    /** Charge the meeting fines (absent / late) set under PTA → Settings as PTA dues. */
    public function chargeFines(PtaMeeting $meeting, \App\Services\PtaFineService $fines)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        $plan = $fines->plan($meeting);
        if (! $plan['applies']) {
            return back()->with('error', $plan['reason']);
        }
        if (! $plan['absent'] && ! $plan['late']) {
            return back()->with('error', 'There is nobody left to fine for this meeting.');
        }
        $done = \Illuminate\Support\Facades\Cache::lock('pta-fines-'.$meeting->id, 60)->get(fn () => $fines->charge($meeting));
        if (! $done) {
            return back()->with('error', 'Fines for this meeting are already being charged. Refresh in a moment.');
        }
        $parts = array_filter([
            $done['absent'] ? number_format($done['absent']).' absent' : null,
            $done['late'] ? number_format($done['late']).' late' : null,
        ]);

        return back()->with('success', 'Fined '.implode(' and ', $parts).' '.Str::plural('parent', $done['absent'] + $done['late']).', '
            .school_currency().' '.number_format($done['total'], 2).' in all. The fines are on their PTA dues and show in the parent portal.');
    }

    /** Remove a meeting fine nobody has paid yet, e.g. a parent who had leave or was checked in late by mistake. */
    public function waiveFine(PtaDue $due)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        if (! $due->fine) {
            return back()->with('error', 'Only meeting fines can be waived here.');
        }
        if ($due->paid_amount > 0) {
            return back()->with('error', 'This fine has a payment on it, so it can’t be waived.');
        }
        $who = $due->member?->user?->name ?? 'the parent';
        $due->delete();

        return back()->with('success', 'Fine waived for '.$who.'.');
    }

    public function updateMeeting(Request $request, PtaMeeting $meeting)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150', 'status' => 'required|in:scheduled,ongoing,completed,cancelled',
            'minutes' => 'nullable|string', 'venue' => 'nullable|string|max:150',
        ]);

        if ($data['status'] === 'completed') {
            $data['quorum_met'] = app(PtaAttendanceService::class)->quorumMet($meeting);
        }

        $meeting->update($data);
        return back()->with('success', 'Meeting updated.');
    }

    public function storeResolution(Request $request, PtaMeeting $meeting)
    {
        $data = $request->validate([
            'description' => 'required|string', 'votes_yes' => 'nullable|integer|min:0',
            'votes_no' => 'nullable|integer|min:0', 'votes_abstain' => 'nullable|integer|min:0',
            'assigned_to' => 'nullable|exists:pta_members,id', 'deadline' => 'nullable|date',
        ]);
        $data['meeting_id'] = $meeting->id;
        $yes = $data['votes_yes'] ?? 0; $no = $data['votes_no'] ?? 0;
        $data['result'] = ($yes + $no > 0) ? ($yes > $no ? 'passed' : 'rejected') : 'pending';
        PtaResolution::create($data);
        return back()->with('success', 'Resolution recorded.');
    }

    // ── Dues / Finance ──────────────────────────────────────────────
    public function finance(Request $request): View
    {
        $schoolId = auth()->user()->school_id;
        $term = Term::where('is_active', true)->first();
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $bill = in_array($request->query('bill'), ['dues', 'fines'], true) ? $request->query('bill') : null;
        $fineMeeting = $bill === 'fines' && $request->integer('meeting') ? PtaMeeting::find($request->integer('meeting')) : null;

        $dues = PtaDue::with(['member.user:id,name,phone', 'term:id,name'])->where('school_id', $schoolId)
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($bill === 'dues', fn ($w) => $w->whereNull('fine'))
            ->when($bill === 'fines', fn ($w) => $w->whereNotNull('fine'))
            ->when($fineMeeting, fn ($w) => $w->where('meeting_id', $fineMeeting->id))
            ->when($q !== '', fn ($w) => $w->whereHas('member.user', fn ($u) => $u->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))))
            ->orderByRaw("CASE status WHEN 'unpaid' THEN 0 WHEN 'partial' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')->paginate(25)->withQueryString();
        $byStatus = PtaDue::where('school_id', $schoolId)->selectRaw('status, COUNT(*) as c, SUM(amount) as a, SUM(paid_amount) as p')
            ->groupBy('status')->get()->keyBy('status');
        $totalIncome = (float) PtaDue::where('school_id', $schoolId)->sum('paid_amount');
        $totalTarget = (float) PtaDue::where('school_id', $schoolId)->sum('amount');
        $donationsTotal = (float) PtaDonation::sum('amount');

        $expenses = PtaExpense::with(['approver.user', 'project:id,name'])->where('school_id', $schoolId)->orderByDesc('expense_date')->get();
        $counted = $expenses->where('approval_status', '!=', 'rejected');
        $totalExpense = (float) $counted->sum('amount');
        $balance = $totalIncome + $donationsTotal - $totalExpense;
        $byCategory = $counted->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();
        $pendingExpenses = $expenses->where('approval_status', 'pending')->values();
        $budgets = PtaBudget::where('school_id', $schoolId)->orderByRaw("CASE status WHEN 'proposed' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")->get();
        $projects = PtaProject::whereIn('status', ['proposed', 'approved', 'active'])->orderBy('name')->get(['id', 'name']);
        $trend = $this->moneyTrend();

        // Online payments from the parent portal: the latest ones, and what came in that way
        $onlinePayments = \App\Models\PtaDuePayment::with('member.user:id,name,phone')->where('school_id', $schoolId)
            ->whereIn('status', ['success', 'pending'])->latest()->limit(10)->get();
        $online = \App\Models\PtaDuePayment::where('school_id', $schoolId)->where('status', 'success')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(applied_amount), 0) as total')->first();

        $duesPay = app(\App\Services\PtaDuesPaymentService::class);
        $payOnline = $duesPay->onlineEnabled(current_school());
        $payUrl = $payOnline ? route('pta.pay', $duesPay->payToken(current_school())) : null;
        $payQr = $payUrl ? (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)->errorCorrection('M')->generate($payUrl) : null;

        return view('admin.pta.finance', compact('dues', 'totalIncome', 'totalTarget', 'totalExpense', 'balance', 'expenses', 'budgets', 'term',
            'status', 'q', 'byStatus', 'donationsTotal', 'byCategory', 'pendingExpenses', 'projects', 'trend', 'onlinePayments', 'online', 'payUrl', 'payQr', 'bill', 'fineMeeting'));
    }

    /** A printable poster with the pay-by-QR code, for meetings and notice boards. */
    public function payPoster(\App\Services\PtaDuesPaymentService $payments): View
    {
        $school = current_school();
        abort_unless($payments->onlineEnabled($school), 404);
        $url = route('pta.pay', $payments->payToken($school));

        return view('admin.pta.pay-poster', ['school' => $school, 'url' => $url,
            'qr' => (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(520)->margin(1)->errorCorrection('M')->generate($url)]);
    }

    /** Replace the pay-by-QR link; printed posters with the old code stop working. */
    public function newPayLink(\App\Services\PtaDuesPaymentService $payments)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
        $payments->newPayToken(current_school());

        return back()->with('success', 'New pay link made. Old QR posters no longer work, so print the new one.');
    }

    /** Ask Paystack about an online dues payment still waiting for confirmation. */
    public function checkOnlinePayment(\App\Models\PtaDuePayment $payment, \App\Services\PtaDuesPaymentService $payments)
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);

        return match ($payments->settle($payment)) {
            'paid' => back()->with('success', 'Paystack confirmed '.$payment->fresh()->receipt_number.'. The dues are updated.'),
            'failed' => back()->with('error', 'Paystack says this payment was not completed, so the dues are unchanged.'),
            default => back()->with('error', 'Paystack did not answer. Try again in a few minutes.'),
        };
    }

    public function storeDue(Request $request)
    {
        $data = $request->validate([
            'member_id' => 'required|exists:pta_members,id',
            'amount' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['term_id'] = Term::where('is_active', true)->value('id');
        $data['paid_amount'] = $data['paid_amount'] ?? 0;
        $data['status'] = $data['paid_amount'] >= $data['amount'] ? 'paid' : ($data['paid_amount'] > 0 ? 'partial' : 'unpaid');
        if ($data['paid_amount'] > 0) $data['payment_date'] = now();
        PtaDue::create($data);
        return back()->with('success', 'Due recorded.');
    }

    public function recordPayment(Request $request, PtaDue $due)
    {
        $request->validate(['amount' => 'required|numeric|min:0.01']);
        $due->paid_amount += $request->amount;
        $due->status = $due->paid_amount >= $due->amount ? 'paid' : 'partial';
        $due->payment_date = now();
        $due->save();
        return back()->with('success', 'Payment recorded.');
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string|max:50', 'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string', 'expense_date' => 'required|date',
            'project_id' => 'nullable|exists:pta_projects,id',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        PtaExpense::create($data);

        if ($data['project_id']) {
            PtaProject::where('id', $data['project_id'])->increment('spent', $data['amount']);
        }

        return back()->with('success', 'Expense recorded.');
    }

    // ── Projects ────────────────────────────────────────────────────
    public function projects(): View
    {
        $projects = PtaProject::withCount('updates', 'committees')->withMax('updates', 'created_at')->orderByDesc('created_at')->get();
        $meetings = PtaMeeting::orderByDesc('meeting_date')->limit(20)->get();
        $raised = PtaDonation::whereNotNull('project_id')->selectRaw('project_id, SUM(amount) as total')->groupBy('project_id')->pluck('total', 'project_id');
        return view('admin.pta.projects', compact('projects', 'meetings', 'raised'));
    }

    public function storeProject(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'description' => 'nullable|string',
            'budget' => 'required|numeric|min:0', 'start_date' => 'nullable|date', 'end_date' => 'nullable|date',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        PtaProject::create($data);
        return back()->with('success', 'Project created.');
    }

    public function showProject(PtaProject $project): View
    {
        $project->load(['updates.poster', 'committees.member.user', 'expenses']);
        $donations = PtaDonation::where('project_id', $project->id)->latest('donation_date')->get();
        return view('admin.pta.project-detail', compact('project', 'donations'));
    }

    public function updateProject(Request $request, PtaProject $project)
    {
        $data = $request->validate([
            'status' => 'required|in:proposed,approved,active,completed,cancelled',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);
        $project->update($data);
        return back()->with('success', 'Project updated.');
    }

    public function storeProjectUpdate(Request $request, PtaProject $project)
    {
        $data = $request->validate(['update_text' => 'required|string']);
        $data['project_id'] = $project->id;
        $data['posted_by'] = auth()->id();
        PtaProjectUpdate::create($data);
        return back()->with('success', 'Update posted.');
    }

    public function addCommitteeMember(Request $request, PtaProject $project)
    {
        $request->validate(['member_id' => 'required|exists:pta_members,id', 'role' => 'required|in:chair,secretary,member']);
        PtaCommittee::updateOrCreate(
            ['project_id' => $project->id, 'member_id' => $request->member_id],
            ['role' => $request->role]
        );
        return back()->with('success', 'Committee member added.');
    }

    public function removeCommitteeMember(PtaCommittee $committee)
    {
        $committee->delete();
        return back()->with('success', 'Committee member removed.');
    }

    // ── Phase 1: Bulk Dues ──────────────────────────────────────────
    public function bulkDues(PtaAudienceService $audience): View
    {
        $schoolId = auth()->user()->school_id;
        $term = Term::where('is_active', true)->first();
        $totalMembers = PtaMember::where('status', 'active')->count();
        $existingDues = $term ? PtaDue::where('term_id', $term->id)->whereNull('fine')->count() : 0;
        $batches = PtaDue::whereNotNull('batch_id')->select('batch_id', DB::raw('MAX(label) as label'), DB::raw('COUNT(*) as cnt'), DB::raw('SUM(amount) as total'), DB::raw('SUM(paid_amount) as paid'), DB::raw('MIN(created_at) as created'), DB::raw("SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_cnt"))
            ->groupBy('batch_id')->orderByDesc('created')->get();

        // Preview for "all parents" and the usual bill name; the picker refreshes it live
        $plan = $this->ptaService->billPlan($schoolId, $term?->id, null, old('label'));
        $preview = ['members' => count($plan['bill']), 'children' => $plan['children'], 'skipped' => $plan['skipped']];
        $termStats = $term ? PtaDue::where('term_id', $term->id)->whereNull('fine')->selectRaw("SUM(amount) as total, SUM(paid_amount) as paid, SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_cnt")->first() : null;
        $labels = PtaDue::whereNotNull('label')->whereNull('fine')->distinct()->orderBy('label')->limit(12)->pluck('label');
        $audienceOptions = $audience->options();

        return view('admin.pta.bulk-dues', compact('term', 'totalMembers', 'existingDues', 'batches', 'preview', 'termStats', 'labels', 'audienceOptions'));
    }

    /** Live count for the bill form: parents in the chosen groups, children, and who is skipped. */
    public function bulkDuesPreview(Request $request, PtaAudienceService $audience)
    {
        $schoolId = auth()->user()->school_id;
        $groups = $audience->normalize((array) $request->input('audience', []));
        $plan = $this->ptaService->billPlan($schoolId, Term::where('is_active', true)->value('id'), $groups, (string) $request->query('label'));

        return response()->json($audience->preview($schoolId, $groups) + ['label' => $audience->describe($groups),
            'to_bill' => count($plan['bill']), 'children' => $plan['children'], 'skipped' => $plan['skipped']]);
    }

    public function generateBulkDues(Request $request, PtaAudienceService $audience)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'label' => 'nullable|string|max:80',
        ]);
        if (! Term::where('is_active', true)->exists()) {
            return back()->withInput()->with('error', 'Set an active term first. Dues are billed per term.');
        }
        $schoolId = auth()->user()->school_id;
        // validated() keeps only audience.mode, so read the groups from the request (normalize() cleans them)
        $groups = $audience->normalize((array) $request->input('audience', []) ?: null);
        if ($groups !== null && $audience->members($schoolId, $groups)->doesntExist()) {
            return back()->withInput()->with('error', 'Nobody matches the groups you picked. Choose other groups or bill all parents.');
        }
        @set_time_limit(120);
        $label = PtaDue::normalLabel($request->input('label'));
        $result = $this->ptaService->bulkGenerateDues($schoolId, (float) $request->amount, null, $groups, $label);
        $what = '“'.($label ?? PtaDue::DEFAULT_LABEL).'”'.($groups ? ' for '.$audience->describe($groups) : '');
        if ($result['created'] === 0) {
            return back()->withInput()->with('error', $result['skipped']
                ? "No new bills: all {$result['skipped']} parents in this group already have {$what} this term. Give the bill a different name to charge them again."
                : 'No active PTA members to bill. Enroll parents first.');
        }

        return back()->with('success', 'Billed '.number_format($result['created']).' '.Str::plural('parent', $result['created']).' '.$what.', totalling '
            .school_currency().' '.number_format($result['total_amount'], 2).($result['skipped'] ? " ({$result['skipped']} skipped: already billed this term)." : '.'));
    }

    // ── Phase 1: SMS ────────────────────────────────────────────────
    public function sendMeetingReminder(PtaMeeting $meeting)
    {
        if (! $this->smsLock("meeting-{$meeting->id}")) {
            return back()->with('error', 'This reminder is already being sent. Please wait a few minutes before sending it again.');
        }
        $queued = $this->ptaService->sendMeetingReminder($meeting, current_school());
        return $this->smsQueuedResponse($queued, 'Meeting reminder', 'No active members have a phone number on record.');
    }

    public function sendDuesReminder()
    {
        $schoolId = auth()->user()->school_id;
        if (! $this->smsLock("dues-{$schoolId}")) {
            return back()->with('error', 'Dues reminders are already being sent. Please wait a few minutes before sending again.');
        }
        $queued = $this->ptaService->sendDuesReminder($schoolId, null, current_school());
        return $this->smsQueuedResponse($queued, 'Dues reminder', 'No unpaid dues are waiting for a reminder this term.');
    }

    public function sendResolutionNotification(PtaMeeting $meeting)
    {
        if (! $this->smsLock("resolutions-{$meeting->id}")) {
            return back()->with('error', 'These resolutions are already being sent. Please wait a few minutes before sending again.');
        }
        $queued = $this->ptaService->sendResolutionNotification($meeting, current_school());
        return $this->smsQueuedResponse($queued, 'Resolution notice', 'Nothing to send: record a passed or rejected resolution first, and make sure members have phone numbers.');
    }

    /** Stops a double click from texting every parent twice. */
    private function smsLock(string $key): bool
    {
        return \Illuminate\Support\Facades\Cache::add('pta-sms:' . $key, 1, now()->addMinutes(5));
    }

    private function smsQueuedResponse(int $queued, string $what, string $none)
    {
        if ($queued === 0) {
            return back()->with('error', $none);
        }
        return back()->with('success', "{$what} is being sent to " . number_format($queued) . ' members in the background. It can take a few minutes to reach everyone.');
    }

    // ── Phase 1: RSVP ───────────────────────────────────────────────
    public function updateRsvp(Request $request, PtaMeeting $meeting)
    {
        $request->validate(['member_id' => 'required', 'response' => 'required|in:yes,no,maybe']);
        $this->ptaService->processRsvp($meeting->id, $request->member_id, $request->response);
        return back()->with('success', 'RSVP updated.');
    }

    // ── Phase 1: Donations ──────────────────────────────────────────
    public function donations(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = array_key_exists((string) $request->query('type'), PtaDonation::DONOR_TYPES) ? $request->query('type') : null;
        $donations = PtaDonation::with(['member.user', 'project', 'recorder'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('donor_name', 'like', "%{$q}%")->orWhere('donor_phone', 'like', "%{$q}%")->orWhere('receipt_number', 'like', "%{$q}%")->orWhere('purpose', 'like', "%{$q}%")))
            ->when($type, fn ($w) => $w->where('donor_type', $type))
            ->orderByDesc('donation_date')->orderByDesc('id')->paginate(20)->withQueryString();
        $totalDonations = PtaDonation::sum('amount');
        $thisYear = PtaDonation::whereYear('donation_date', now()->year)->sum('amount');
        $thisMonth = PtaDonation::where('donation_date', '>=', now()->startOfMonth())->sum('amount');
        $donorCount = PtaDonation::distinct()->count('donor_name');
        $giftCount = PtaDonation::count();
        $byType = PtaDonation::selectRaw('donor_type, SUM(amount) as total, COUNT(*) as c')->groupBy('donor_type')->orderByDesc('total')->get();
        $topDonors = PtaDonation::selectRaw('donor_name, donor_type, SUM(amount) as total, COUNT(*) as c')->groupBy('donor_name', 'donor_type')->orderByDesc('total')->limit(5)->get();
        $byProject = PtaDonation::whereNotNull('project_id')->with('project:id,name,budget')->selectRaw('project_id, SUM(amount) as total')->groupBy('project_id')->orderByDesc('total')->get();
        $projects = PtaProject::whereIn('status', ['active', 'approved'])->get();
        $trend = $this->moneyTrend();
        return view('admin.pta.donations', compact('donations', 'totalDonations', 'thisYear', 'projects', 'thisMonth', 'donorCount', 'giftCount', 'byType', 'topDonors', 'byProject', 'trend', 'q', 'type'));
    }

    public function storeDonation(Request $request)
    {
        $data = $request->validate([
            'donor_name' => 'required|string|max:150', 'donor_phone' => 'nullable|string|max:20',
            'donor_type' => 'required|in:' . implode(',', array_keys(PtaDonation::DONOR_TYPES)),
            'amount' => 'required|numeric|min:0.01', 'purpose' => 'nullable|string|max:200',
            'donation_date' => 'required|date', 'payment_method' => 'nullable|string|max:30',
            'member_id' => 'nullable|exists:pta_members,id',
            'project_id' => 'nullable|exists:pta_projects,id',
            'notes' => 'nullable|string',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['recorded_by'] = auth()->id();
        $data['receipt_number'] = $this->ptaService->generateReceiptNumber($data['school_id']);
        PtaDonation::create($data);
        return back()->with('success', "Donation recorded. Receipt: {$data['receipt_number']}");
    }

    // ── Phase 1: Budget Approval ────────────────────────────────────
    public function storeBudget(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string|max:80', 'proposed' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['term_id'] = Term::where('is_active', true)->value('id');
        PtaBudget::create($data);
        return back()->with('success', 'Budget proposal submitted.');
    }

    public function approveBudget(Request $request, PtaBudget $budget)
    {
        $request->validate(['status' => 'required|in:approved,rejected', 'approved' => 'nullable|numeric|min:0']);
        $budget->update([
            'status' => $request->status,
            'approved' => $request->status === 'approved' ? ($request->approved ?? $budget->proposed) : 0,
            'approved_at_meeting' => $request->meeting_id ?? null,
        ]);
        return back()->with('success', 'Budget ' . $request->status . '.');
    }

    // ── Phase 1: Expense Approval ───────────────────────────────────
    public function approveExpense(Request $request, PtaExpense $expense)
    {
        $request->validate(['approval_status' => 'required|in:approved,rejected', 'rejection_reason' => 'nullable|string']);
        $expense->update([
            'approval_status' => $request->approval_status,
            'rejection_reason' => $request->approval_status === 'rejected' ? $request->rejection_reason : null,
        ]);
        return back()->with('success', 'Expense ' . $request->approval_status . '.');
    }

    // ── Phase 2: Meeting Minutes PDF ────────────────────────────────
    public function minutesPdf(PtaMeeting $meeting)
    {
        $meeting->load(['resolutions.assignee.user']);
        $school = current_school();
        // Only the members present are listed; the total is just a count
        $attended = $meeting->attendances()->where('attended', true)->with('member.user:id,name')->get();
        $totalMembers = app(PtaAttendanceService::class)->quorumBase($meeting)['count'];
        $invited = $meeting->attendances()->count();
        $audienceLabel = app(PtaAudienceService::class)->describe($meeting->audience);
        $pdf = Pdf::loadView('admin.pta.minutes-pdf', compact('meeting', 'school', 'attended', 'totalMembers', 'invited', 'audienceLabel'))->setPaper('A4', 'portrait');
        return $pdf->stream("pta-minutes-{$meeting->meeting_date->format('Y-m-d')}.pdf");
    }

    // ── Phase 2: Annual Report PDF ──────────────────────────────────
    public function annualReport(Request $request)
    {
        $year = $request->year ?? now()->year;
        $schoolId = auth()->user()->school_id;
        $school = current_school();
        $currency = $school?->currency() ?? 'GHS ';

        $totalMembers = PtaMember::where('school_id', $schoolId)->where('status', 'active')->count();
        $executives = PtaMember::where('school_id', $schoolId)->where('role', '!=', 'member')->where('status', 'active')->with('user')->get();

        $meetings = PtaMeeting::where('school_id', $schoolId)->whereYear('meeting_date', $year)
            ->where('status', 'completed')->with(['resolutions'])
            ->withCount(['attendances', 'attendances as attended_count' => fn ($q) => $q->where('attended', true)])
            ->orderBy('meeting_date')->get();
        $meetingsHeld = $meetings->count();

        $totalIncome = PtaDue::where('school_id', $schoolId)->sum('paid_amount');
        $totalExpenses = PtaExpense::where('school_id', $schoolId)->whereYear('expense_date', $year)->sum('amount');
        $totalDonations = PtaDonation::where('school_id', $schoolId)->whereYear('donation_date', $year)->sum('amount');

        $duesPaid = PtaDue::where('school_id', $schoolId)->where('status', 'paid')->count();
        $duesPaidAmount = PtaDue::where('school_id', $schoolId)->where('status', 'paid')->sum('paid_amount');
        $duesPartial = PtaDue::where('school_id', $schoolId)->where('status', 'partial')->count();
        $duesPartialAmount = PtaDue::where('school_id', $schoolId)->where('status', 'partial')->sum('paid_amount');
        $duesUnpaid = PtaDue::where('school_id', $schoolId)->where('status', 'unpaid')->count();
        $duesUnpaidAmount = PtaDue::where('school_id', $schoolId)->where('status', 'unpaid')->sum('amount');

        $expensesByCategory = PtaExpense::where('school_id', $schoolId)->whereYear('expense_date', $year)
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get();

        $projects = PtaProject::where('school_id', $schoolId)->get();
        $allResolutions = PtaResolution::whereHas('meeting', fn($q) => $q->where('school_id', $schoolId)->whereYear('meeting_date', $year))
            ->with('meeting')->where('result', '!=', 'pending')->get();

        $pdf = Pdf::loadView('admin.pta.annual-report-pdf', compact(
            'school', 'year', 'currency', 'totalMembers', 'executives', 'meetings', 'meetingsHeld',
            'totalIncome', 'totalExpenses', 'totalDonations',
            'duesPaid', 'duesPaidAmount', 'duesPartial', 'duesPartialAmount', 'duesUnpaid', 'duesUnpaidAmount',
            'expensesByCategory', 'projects', 'allResolutions'
        ))->setPaper('A4', 'portrait');

        return $pdf->stream("pta-annual-report-{$year}.pdf");
    }

    // ── Phase 2: Calendar Integration ───────────────────────────────
    public function syncToCalendar(PtaMeeting $meeting)
    {
        $exists = SchoolEvent::where('event_type', 'meeting')
            ->where('title', 'PTA: ' . $meeting->title)
            ->where('event_date', $meeting->meeting_date)
            ->exists();

        if (!$exists) {
            SchoolEvent::create([
                'school_id'   => $meeting->school_id,
                'title'       => 'PTA: ' . $meeting->title,
                'description' => ($meeting->venue ? "Venue: {$meeting->venue}\n" : '') . 'Time: ' . $meeting->timeRange(),
                'event_date'  => $meeting->meeting_date,
                'event_time'  => $meeting->start_time,
                'venue'       => $meeting->venue,
                'event_type'  => 'meeting',
                'audience'    => 'parents',
                'created_by'  => auth()->id(),
            ]);
        }
        return back()->with('success', $exists ? 'Already on calendar.' : 'Meeting added to school calendar.');
    }

    // ── Phase 3: Auto-Enrollment ───────────────────────────────────
    public function autoEnroll()
    {
        $schoolId = auth()->user()->school_id;
        @set_time_limit(90);

        // Do ~20s of work now; a large backlog continues on the queue in slices.
        $result = $this->ptaService->autoEnrollParents($schoolId, microtime(true) + 20);

        $msg = "{$result['enrolled']} parents enrolled";
        if ($result['accounts_created']) $msg .= " ({$result['accounts_created']} new parent accounts — those with an email set their password via \"Forgot password\" on the parent login)";
        $msg .= '.';

        if ($result['remaining'] > 0) {
            \Illuminate\Support\Facades\Cache::put(\App\Jobs\AutoEnrollPtaParentsJob::statusKey($schoolId), [
                'enrolled' => $result['enrolled'], 'accounts_created' => $result['accounts_created'],
                'remaining' => $result['remaining'], 'running' => true, 'updated_at' => now()->toIso8601String(),
            ], now()->addDay());
            \App\Jobs\AutoEnrollPtaParentsJob::dispatch($schoolId, $result['remaining'])->onQueue('default');
            $msg .= " {$result['remaining']} more guardians are being enrolled in the background — refresh this page in a few minutes.";
        }
        if ($result['skipped']) $msg .= " {$result['skipped']} guardians skipped (no phone or email on record).";

        return back()->with('success', $msg);
    }

    public function deactivateGraduated()
    {
        $deactivated = $this->ptaService->deactivateGraduated(auth()->user()->school_id);
        return back()->with('success', "{$deactivated} members deactivated (no active children).");
    }

    // ── Phase 3: Live Voting ────────────────────────────────────────
    public function createResolutionVote(PtaResolution $resolution)
    {
        // The Elections module only accepts students as candidates, so Yes/No ballots cannot be stored yet.
        return back()->with('error', 'Online voting on resolutions is not available yet. Record the Yes/No/Abstain counts on the resolution instead.');
    }

    public function syncVoteResults(Request $request, PtaResolution $resolution)
    {
        $vote = \App\Models\Vote::find($request->vote_id);
        if ($vote) {
            $this->ptaService->syncVoteResults($resolution, $vote);
            return back()->with('success', 'Vote results synced to resolution.');
        }
        return back()->with('error', 'Vote not found.');
    }

    // ── Phase 3: Executive Election ─────────────────────────────────
    public function createElection()
    {
        // Parents cannot be election candidates yet (the Elections module only accepts students).
        return back()->with('error', 'Online PTA executive elections are not available yet. Set executive roles on the Members page.');
    }

    public function applyElectionResults(Request $request)
    {
        $vote = \App\Models\Vote::find($request->vote_id);
        if (!$vote) return back()->with('error', 'Election not found.');
        $updated = $this->ptaService->applyElectionResults($vote, auth()->user()->school_id);
        return back()->with('success', "{$updated} executive roles updated from election results.");
    }

    public function exportMembers(Request $request, PtaAudienceService $audience)
    {
        // the list on screen: same search, views and filters; active members unless a status is picked
        $view = in_array($request->query('view'), ['exec', 'owing', 'nophone'], true) ? $request->query('view') : null;
        $members = $this->memberQuery($request, $audience, $view, auth()->user()->school_id)
            ->when(! $request->status, fn ($q) => $q->where('status', 'active'))->orderBy('role')->get();

        // Children per parent account, from the guardians table (active students only)
        $wards = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->whereIn('guardians.user_id', $members->pluck('user_id')->filter())
            ->where('students.is_active', true)
            ->select('guardians.user_id', 'students.full_name')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('full_name')->unique()->implode('; '));

        $rows = $members->map(fn ($m) => [
            $m->user?->name ?? '',
            PtaMember::ROLES[$m->role] ?? ucfirst(str_replace('_', ' ', $m->role)),
            $wards[$m->user_id] ?? '',
            $m->user?->phone ?? '',
            str_ends_with((string) $m->user?->email, '@no-email.invalid') ? '' : ($m->user?->email ?? ''),
            ucfirst($m->status),
            ($m->joined_at ?? $m->created_at)?->format('d/m/Y'),
        ]);

        return \App\Services\CsvExportService::download($rows,
            ['Name', 'Role', 'Children', 'Phone', 'Email', 'Status', 'Joined'],
            'pta-members-' . date('Y-m-d') . '.csv');
    }

    public function meetingIcal(PtaMeeting $meeting)
    {
        $school = current_school();
        $start = $meeting->meeting_date->format('Ymd') . 'T' . str_replace(':', '', substr($meeting->start_time, 0, 5)) . '00';
        $end = $meeting->end_time ? $meeting->meeting_date->format('Ymd') . 'T' . str_replace(':', '', substr($meeting->end_time, 0, 5)) . '00' : $start;

        $lines = [
            "BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//SchoolERP//PTA//EN",
            "BEGIN:VEVENT",
            "UID:pta-meeting-{$meeting->id}@" . ($school->name ?? 'school'),
            "SUMMARY:PTA: {$meeting->title}",
            "DTSTART;TZID=Africa/Accra:{$start}",
            "DTEND;TZID=Africa/Accra:{$end}",
        ];
        if ($meeting->venue) $lines[] = "LOCATION:{$meeting->venue}";
        $lines[] = "END:VEVENT";
        $lines[] = "END:VCALENDAR";

        return response(implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="pta-meeting-' . Str::slug($meeting->title) . '.ics"',
        ]);
    }
}
