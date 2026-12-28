<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{PtaMember, PtaMeeting, PtaMeetingAttendance, PtaResolution, PtaDue, PtaExpense, PtaProject, PtaProjectUpdate, PtaCommittee, PtaBudget, PtaDonation, SchoolEvent, Term, User};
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
        $executives = PtaMember::where('status', 'active')->where('role', '!=', 'member')->with('user')->get();
        $nextMeeting = PtaMeeting::where('meeting_date', '>=', today())->where('status', 'scheduled')->orderBy('meeting_date')->first();
        $recentMeeting = PtaMeeting::where('status', 'completed')->orderByDesc('meeting_date')->first();

        $term = Term::where('is_active', true)->first();
        $duesIncome = PtaDue::where('school_id', $schoolId)->sum('paid_amount');
        $duesTarget = PtaDue::where('school_id', $schoolId)->sum('amount');
        $duesPct = $duesTarget > 0 ? round($duesIncome / $duesTarget * 100) : 0;
        $expenses = PtaExpense::where('school_id', $schoolId)->sum('amount');
        $balance = $duesIncome - $expenses;

        $activeProjects = PtaProject::where('status', 'active')->count();
        $pendingResolutions = PtaResolution::where('status', 'pending')->count();

        return view('admin.pta.index', compact(
            'totalMembers', 'executives', 'nextMeeting', 'recentMeeting',
            'duesIncome', 'duesTarget', 'duesPct', 'expenses', 'balance',
            'activeProjects', 'pendingResolutions'
        ));
    }

    // ── Members ─────────────────────────────────────────────────────
    public function members(Request $request): View
    {
        $members = PtaMember::with('user')
            ->when($request->role, fn($q, $r) => $q->where('role', $r))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->search, fn($q, $s) => $q->whereHas('user', fn($q2) => $q2->where('name', 'like', "%{$s}%")))
            ->orderByRaw("FIELD(role, 'chairman','vice_chairman','secretary','treasurer','financial_secretary','organizer','member')")
            ->paginate(30);

        // Load guardian details for each member
        $guardianData = DB::table('guardians')
            ->whereIn('user_id', $members->pluck('user_id')->filter())
            ->select('user_id', 'phone_number', 'occupation')
            ->get()
            ->keyBy('user_id');

        $parents = User::where('role', 'parent')->where('is_active', true)
            ->whereNotIn('id', PtaMember::pluck('user_id'))
            ->orderBy('name')->get(['id', 'name']);

        $totalActive = PtaMember::where('status', 'active')->count();
        $totalInactive = PtaMember::where('status', 'inactive')->count();
        $executives = PtaMember::where('status', 'active')->where('role', '!=', 'member')->count();
        $guardiansWithoutAccount = DB::table('guardians')
            ->join('students', 'students.id', '=', 'guardians.student_id')
            ->where('students.is_active', true)
            ->whereNull('guardians.user_id')
            ->distinct('guardians.phone_number')
            ->count();

        return view('admin.pta.members', compact('members', 'parents', 'totalActive', 'totalInactive', 'executives', 'guardiansWithoutAccount', 'guardianData'));
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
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
        $meetings = PtaMeeting::withCount(['attendances as attended_count' => fn($q) => $q->where('attended', true)])
            ->orderByDesc('meeting_date')->paginate(15);
        $members = PtaMember::where('status', 'active')->with('user')->get();
        return view('admin.pta.meetings', compact('meetings', 'members'));
    }

    public function storeMeeting(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150', 'type' => 'required|in:general,emergency,executive,committee',
            'meeting_date' => 'required|date', 'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i', 'venue' => 'nullable|string|max:150',
        ]);
        $data['school_id'] = auth()->user()->school_id;
        $data['created_by'] = auth()->id();
        $meeting = PtaMeeting::create($data);

        // Auto-create attendance records for all active members
        $members = PtaMember::where('school_id', $data['school_id'])->where('status', 'active')->pluck('id');
        foreach ($members as $mid) {
            PtaMeetingAttendance::create(['meeting_id' => $meeting->id, 'member_id' => $mid]);
        }

        \App\Services\NotificationService::sendToSchoolAdmins('pta_meeting', 'PTA Meeting Scheduled',
            "'{$meeting->title}' scheduled for " . $meeting->meeting_date->format('d M Y') . " at " . ($meeting->venue ?? 'TBD') . '.',
            ['priority' => 'info', 'module' => 'pta', 'icon' => 'info']);

        return back()->with('success', 'Meeting scheduled. ' . $members->count() . ' members notified.');
    }

    public function showMeeting(PtaMeeting $meeting): View
    {
        $meeting->load(['attendances.member.user', 'resolutions.assignee.user', 'creator']);
        $members = PtaMember::where('status', 'active')->with('user')->get();
        return view('admin.pta.meeting-detail', compact('meeting', 'members'));
    }

    public function updateMeeting(Request $request, PtaMeeting $meeting)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150', 'status' => 'required|in:scheduled,ongoing,completed,cancelled',
            'minutes' => 'nullable|string', 'venue' => 'nullable|string|max:150',
        ]);

        if ($data['status'] === 'completed') {
            $attended = $meeting->attendances()->where('attended', true)->count();
            $total = PtaMember::where('school_id', $meeting->school_id)->where('status', 'active')->count();
            $data['quorum_met'] = $total > 0 && ($attended / $total * 100) >= $meeting->quorum_percentage;
        }

        $meeting->update($data);
        return back()->with('success', 'Meeting updated.');
    }

    public function markAttendance(Request $request, PtaMeeting $meeting)
    {
        $attendedIds = $request->input('attended', []);
        $meeting->attendances()->update(['attended' => false]);
        if (!empty($attendedIds)) {
            $meeting->attendances()->whereIn('member_id', $attendedIds)->update(['attended' => true, 'checked_in_at' => now()]);
        }
        return back()->with('success', 'Attendance saved.');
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
    public function finance(): View
    {
        $schoolId = auth()->user()->school_id;
        $term = Term::where('is_active', true)->first();
        $dues = PtaDue::with('member.user')->where('school_id', $schoolId)->orderByDesc('created_at')->paginate(30);
        $totalIncome = PtaDue::where('school_id', $schoolId)->sum('paid_amount');
        $totalTarget = PtaDue::where('school_id', $schoolId)->sum('amount');
        $expenses = PtaExpense::with('approver.user')->where('school_id', $schoolId)->orderByDesc('expense_date')->get();
        $totalExpense = $expenses->sum('amount');
        $balance = $totalIncome - $totalExpense;
        $budgets = PtaBudget::where('school_id', $schoolId)->get();
        $members = PtaMember::where('status', 'active')->with('user')->get();

        return view('admin.pta.finance', compact('dues', 'totalIncome', 'totalTarget', 'totalExpense', 'balance', 'expenses', 'budgets', 'members', 'term'));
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
        $projects = PtaProject::withCount('updates', 'committees')->orderByDesc('created_at')->get();
        $members = PtaMember::where('status', 'active')->with('user')->get();
        $meetings = PtaMeeting::orderByDesc('meeting_date')->limit(20)->get();
        return view('admin.pta.projects', compact('projects', 'members', 'meetings'));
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
        $members = PtaMember::where('status', 'active')->with('user')->get();
        return view('admin.pta.project-detail', compact('project', 'members'));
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
    public function bulkDues(): View
    {
        $term = Term::where('is_active', true)->first();
        $totalMembers = PtaMember::where('status', 'active')->count();
        $existingDues = $term ? PtaDue::where('term_id', $term->id)->count() : 0;
        $batches = PtaDue::whereNotNull('batch_id')->select('batch_id', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(amount) as total'), DB::raw('SUM(paid_amount) as paid'), DB::raw('MIN(created_at) as created'))
            ->groupBy('batch_id')->orderByDesc('created')->get();
        return view('admin.pta.bulk-dues', compact('term', 'totalMembers', 'existingDues', 'batches'));
    }

    public function generateBulkDues(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'due_type' => 'required|in:per_family,per_child',
        ]);
        if (! Term::where('is_active', true)->exists()) {
            return back()->withInput()->with('error', 'Set an active term first. Dues are billed per term.');
        }
        @set_time_limit(120);
        $result = $this->ptaService->bulkGenerateDues(
            auth()->user()->school_id, (float) $request->amount, null, $request->due_type
        );
        if ($result['created'] === 0) {
            return back()->with('error', $result['skipped']
                ? "No new dues: all {$result['skipped']} active members already have a due this term."
                : 'No active PTA members to bill. Enroll parents first.');
        }
        return back()->with('success', 'Generated ' . number_format($result['created']) . ' dues totalling '
            . number_format($result['total_amount'], 2) . ($result['skipped'] ? " ({$result['skipped']} members skipped — already billed this term)." : '.'));
    }

    // ── Phase 1: SMS ────────────────────────────────────────────────
    public function sendMeetingReminder(PtaMeeting $meeting)
    {
        $sent = $this->ptaService->sendMeetingReminder($meeting, current_school());
        return back()->with('success', "Meeting reminder sent to {$sent} members.");
    }

    public function sendDuesReminder()
    {
        $sent = $this->ptaService->sendDuesReminder(auth()->user()->school_id, null, current_school());
        return back()->with('success', "Dues reminder sent to {$sent} members.");
    }

    public function sendResolutionNotification(PtaMeeting $meeting)
    {
        $sent = $this->ptaService->sendResolutionNotification($meeting, current_school());
        return back()->with('success', "Resolution notification sent to {$sent} members.");
    }

    // ── Phase 1: RSVP ───────────────────────────────────────────────
    public function updateRsvp(Request $request, PtaMeeting $meeting)
    {
        $request->validate(['member_id' => 'required', 'response' => 'required|in:yes,no,maybe']);
        $this->ptaService->processRsvp($meeting->id, $request->member_id, $request->response);
        return back()->with('success', 'RSVP updated.');
    }

    // ── Phase 1: Donations ──────────────────────────────────────────
    public function donations(): View
    {
        $donations = PtaDonation::with(['member.user', 'project', 'recorder'])->orderByDesc('donation_date')->paginate(20);
        $totalDonations = PtaDonation::sum('amount');
        $thisYear = PtaDonation::whereYear('donation_date', now()->year)->sum('amount');
        $members = PtaMember::where('status', 'active')->with('user')->get();
        $projects = PtaProject::whereIn('status', ['active', 'approved'])->get();
        return view('admin.pta.donations', compact('donations', 'totalDonations', 'thisYear', 'members', 'projects'));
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
        $meeting->load(['attendances.member.user', 'resolutions.assignee.user']);
        $school = current_school();
        $attended = $meeting->attendances->where('attended', true);
        $allAttendance = $meeting->attendances;
        $pdf = Pdf::loadView('admin.pta.minutes-pdf', compact('meeting', 'school', 'attended', 'allAttendance'))->setPaper('A4', 'portrait');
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
            ->where('status', 'completed')->with(['attendances', 'resolutions'])->orderBy('meeting_date')->get();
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
        $exists = SchoolEvent::where('event_type', 'pta_meeting')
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
                'event_type'  => 'pta_meeting',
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
        $meeting = $resolution->meeting;
        $vote = $this->ptaService->createResolutionVote(auth()->user()->school_id, $resolution, $meeting);
        return back()->with('success', "Live vote created. Election ID: {$vote->id}. Open the Elections page to manage voting.");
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
    public function createElection(Request $request)
    {
        $positions = $request->input('positions', []);
        $vote = $this->ptaService->createExecutiveElection(auth()->user()->school_id, $positions ?: []);
        return back()->with('success', "Executive election created with " . $vote->positions()->count() . " positions. Go to Elections to add candidates and open voting.");
    }

    public function applyElectionResults(Request $request)
    {
        $vote = \App\Models\Vote::find($request->vote_id);
        if (!$vote) return back()->with('error', 'Election not found.');
        $updated = $this->ptaService->applyElectionResults($vote, auth()->user()->school_id);
        return back()->with('success', "{$updated} executive roles updated from election results.");
    }

    public function exportMembers()
    {
        $members = PtaMember::with(['user', 'student'])->where('status', 'active')->orderBy('role')->get();

        $rows = $members->map(fn($m) => [
            $m->user?->name ?? $m->name ?? '',
            $m->role,
            $m->student?->full_name ?? '',
            $m->user?->phone ?? $m->phone ?? '',
            $m->user?->email ?? $m->email ?? '',
            ucfirst($m->status),
            $m->created_at?->format('d/m/Y'),
        ]);

        return \App\Services\CsvExportService::download($rows,
            ['Name', 'Role', 'Ward', 'Phone', 'Email', 'Status', 'Joined'],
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
