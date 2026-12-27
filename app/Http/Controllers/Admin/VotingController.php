<?php
namespace App\Http\Controllers\Admin;
use App\Exports\CandidateVotersExport;
use App\Exports\ElectionResultsExport;
use App\Http\Controllers\Controller;
use App\Models\{Vote, VotePosition, VoteCandidate, VoteResult, Student};
use App\Models\User;
use App\Notifications\ElectionOpenedNotification;
use App\Notifications\ResultsPublishedNotification;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VotingController extends Controller {
    public function __construct(private AuditService $audit) {}

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function resolveVoterType(User $user): string
    {
        if ($user->hasRole('student')) return 'student';
        if ($user->hasRole('parent'))  return 'parent';
        if ($user->hasRole('alumni'))  return 'alumni';
        return 'staff';
    }

    /**
     * Inline SVG data URI — the most reliable way to embed QR codes in DomPDF.
     */
    private function makeQr(string $url): string
    {
        $svg = (string) QrCode::format('svg')->size(80)->margin(0)->generate($url);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private function eligibleVoterCount(Vote $vote): int
    {
        return match($vote->eligible_voters) {
            'student' => Student::where('is_active', true)->admitted()->count(),
            'staff'   => User::where('role', 'staff')->count(),
            'parent'  => User::where('role', 'parent')->count(),
            'alumni'  => User::where('role', 'alumni')->count(),
            default   => 0,
        };
    }

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index() {
        /** @var User $user */
        $user      = auth()->user();
        $canManage = $user->can('manage_elections');

        if ($canManage) {
            $votes = Vote::withCount([
                    'positions',
                    'positions as declared_positions_count' => fn($q) => $q->whereNotNull('declared_at'),
                ])
                ->orderByDesc('id')->paginate(config('school-erp.pagination', 20));
            $voteIds    = $votes->pluck('id');
            $voteTotals = $voteIds->isNotEmpty()
                ? DB::table('vote_results')
                    ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
                    ->whereIn('vote_positions.vote_id', $voteIds)
                    ->groupBy('vote_positions.vote_id')
                    ->selectRaw('vote_positions.vote_id, COUNT(*) as total')
                    ->pluck('total', 'vote_id')
                : collect();

            $stats = [
                'total'     => Vote::count(),
                'open'      => Vote::where('is_open', true)->count(),
                'published' => Vote::whereNotNull('published_at')->count(),
                'draft'     => Vote::where('is_open', false)->whereNull('published_at')->whereNull('closed_at')->count(),
            ];

            return view('admin.elections.index', compact('votes', 'voteTotals', 'canManage', 'stats'));
        }

        // Staff / alumni voter view
        $voterType = $this->resolveVoterType($user);
        $openElections = Vote::where('is_open', true)
            ->where('eligible_voters', $voterType)
            ->with('positions')->get();

        $publishedElections = Vote::whereNotNull('published_at')
            ->where('eligible_voters', $voterType)
            ->orderByDesc('published_at')->get();

        return view('admin.elections.index', compact('openElections', 'publishedElections', 'canManage'));
    }

    // ── Create / Store ────────────────────────────────────────────────────────

    public function create() {
        $this->authorize('manage_elections');
        return view('admin.elections.create');
    }

    public function store(Request $request) {
        $this->authorize('manage_elections');
        $data = $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string|max:1000',
            'eligible_voters'    => 'required|in:student,parent,staff,alumni',
            'scheduled_start_at' => 'required|date',
            'scheduled_end_at'   => 'required|date|after:scheduled_start_at',
            'positions'          => 'nullable|array|max:20',
            'positions.*.name'   => 'required_with:positions|string|max:255',
            'positions.*.description' => 'nullable|string|max:500',
        ]);

        $data['created_by'] = auth()->id();
        $positions = $data['positions'] ?? [];
        unset($data['positions']);

        $vote = Vote::create($data);

        $schoolId = auth()->user()->school_id;
        foreach ($positions as $pos) {
            if (!empty(trim($pos['name']))) {
                $vote->positions()->create([
                    'name'        => $pos['name'],
                    'description' => $pos['description'] ?? null,
                    'school_id'   => $schoolId,
                ]);
            }
        }

        $this->audit->log('election.created', $vote);
        return redirect()->route('admin.elections.show', $vote)->with('success', 'Election saved as draft.');
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(Vote $vote) {
        $this->authorize('manage_elections');
        $vote->loadCount('positions');

        $totalCandidates = $vote->positions()->withCount('candidates')
            ->get()->sum('candidates_count');

        $totalVotes = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->count();

        $uniqueVoters = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->distinct('voter_id')->count('voter_id');

        $eligibleVoterCount = $this->eligibleVoterCount($vote);
        $declaredCount      = $vote->positions()->whereNotNull('declared_at')->count();

        $winnersByPosition = [];
        if ($vote->published_at) {
            $vote->positions()
                ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
                ->get()
                ->each(function ($pos) use (&$winnersByPosition) {
                    $winner = $pos->candidates->sortByDesc('results_count')->first();
                    if ($winner) {
                        $winnersByPosition[] = (object) [
                            'position' => $pos->name,
                            'name'     => $winner->student?->full_name ?? 'Unknown',
                            'photo'    => $winner->photo,
                            'votes'    => (int) $winner->results_count,
                            'total'    => (int) $pos->candidates->sum('results_count'),
                            'initials' => collect(explode(' ', $winner->student?->full_name ?? '?'))
                                ->map(fn($w) => strtoupper(substr($w, 0, 1)))->filter()->take(2)->implode(''),
                        ];
                    }
                });
        }

        return view('admin.elections.show', compact(
            'vote', 'totalCandidates', 'totalVotes',
            'uniqueVoters', 'eligibleVoterCount', 'declaredCount', 'winnersByPosition'
        ));
    }

    // ── Standalone section pages ───────────────────────────────────────────────

    public function standalonePositions(Request $request) {
        $this->authorize('manage_elections');
        $elections  = Vote::orderByDesc('id')->get();
        $selectedId = (int) $request->election_id
            ?: Vote::where('is_open', true)->value('id')
            ?: Vote::orderByDesc('id')->value('id');

        $selectedVote = $selectedId ? Vote::find($selectedId) : null;
        $positions    = collect();

        if ($selectedVote) {
            $positions = $selectedVote->positions()
                ->withCount(['candidates', 'results'])
                ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
                ->get();
            $selectedVote->positions_count = $positions->count();
        }

        return view('admin.elections.standalone-positions', compact('elections', 'selectedVote', 'positions'));
    }

    public function standaloneCandidates(Request $request) {
        $this->authorize('manage_elections');
        $elections  = Vote::orderByDesc('id')->get();
        $selectedId = (int) $request->election_id
            ?: Vote::where('is_open', true)->value('id')
            ?: Vote::orderByDesc('id')->value('id');

        $selectedVote     = $selectedId ? Vote::find($selectedId) : null;
        $positions        = collect();
        $filterPositionId = (int) $request->position_id;

        if ($selectedVote) {
            $positions = $selectedVote->positions()
                ->withCount('candidates')
                ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
                ->get();
            $selectedVote->positions_count = $positions->count();
        }

        $admittedStudents   = $this->candidatePool($selectedVote);
        $excludedByPosition = $positions->mapWithKeys(fn($p) => [
            $p->id => $p->candidates->pluck('student_id')->all(),
        ]);

        return view('admin.elections.standalone-candidates',
            compact('elections', 'selectedVote', 'positions', 'filterPositionId', 'admittedStudents', 'excludedByPosition'));
    }

    // ── Live Dashboard ────────────────────────────────────────────────────────

    public function standaloneLiveDashboard(Request $request) {
        $this->authorize('manage_elections');
        $elections    = Vote::orderByDesc('id')->get();
        $selectedId   = (int) $request->election_id
            ?: Vote::where('is_open', true)->value('id')
            ?: Vote::orderByDesc('id')->value('id');
        $selectedVote = $selectedId ? Vote::find($selectedId) : null;
        if ($selectedVote) {
            $selectedVote->positions_count = $selectedVote->positions()->count();
        }
        return view('admin.elections.live-dashboard', compact('elections', 'selectedVote'));
    }

    public function liveDashboardData(Vote $vote) {
        $this->authorize('manage_elections');

        $posColors = ['#10b981','#0ea5e9','#6366f1','#f59e0b','#ec4899','#94a3b8'];
        $positions  = $vote->positions()
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
            ->get();

        $registeredVoters = $vote->voter_count_at_open ?? $this->eligibleVoterCount($vote);

        $votersCast = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->distinct('vote_results.voter_id')
            ->count('vote_results.voter_id');

        $turnoutPct = $registeredVoters > 0 ? round($votersCast / $registeredVoters * 100, 1) : 0;

        // Class-by-class turnout (students only)
        $classTurnout = [];
        if ($vote->eligible_voters === 'student') {
            $votedByClass = DB::table('vote_results')
                ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
                ->join('students', 'vote_results.voter_id', '=', 'students.user_id')
                ->join('classes', 'students.class_id', '=', 'classes.id')
                ->where('vote_positions.vote_id', $vote->id)
                ->select('classes.id', 'classes.name', DB::raw('COUNT(DISTINCT vote_results.voter_id) as voted'))
                ->groupBy('classes.id', 'classes.name')
                ->orderBy('classes.name')
                ->get();

            $totalsByClass = Student::where('is_active', true)->admitted()
                ->selectRaw('class_id, COUNT(*) as total')
                ->groupBy('class_id')
                ->pluck('total', 'class_id');

            $classTurnout = $votedByClass->map(fn($row) => [
                'class' => $row->name,
                'voted' => (int) $row->voted,
                'total' => (int) ($totalsByClass[$row->id] ?? 0),
                'pct'   => ($totalsByClass[$row->id] ?? 0) > 0
                    ? round($row->voted / $totalsByClass[$row->id] * 100) : 0,
            ])->values()->toArray();
        }

        // Per-position leaderboard
        $positionData = $positions->map(function ($pos, $i) use ($posColors) {
            $sorted   = $pos->candidates->sortByDesc('results_count')->values();
            $posTotal = (int) $sorted->sum('results_count');
            return [
                'id'          => $pos->id,
                'name'        => $pos->name,
                'color'       => $posColors[$i % count($posColors)],
                'total_votes' => $posTotal,
                'candidates'  => $sorted->map(fn($c, $rank) => [
                    'id'    => $c->id,
                    'name'  => $c->student?->full_name ?? 'Unknown',
                    'photo' => $c->photo ? asset('storage/'.$c->photo) : null,
                    'init'  => strtoupper(substr($c->student?->full_name ?? '?', 0, 1)),
                    'votes' => (int) $c->results_count,
                    'pct'   => $posTotal > 0 ? round($c->results_count / $posTotal * 100, 1) : 0,
                    'rank'  => $rank + 1,
                ])->values(),
            ];
        })->values();

        // Recent activity feed — individual voters, last 30 min
        $recentActivity = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->leftJoin('students', 'vote_results.voter_id', '=', 'students.user_id')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->where('vote_results.voted_at', '>=', now()->subMinutes(30))
            ->select('vote_results.voter_id', 'students.full_name', 'classes.name as class_name', 'vote_results.voted_at')
            ->orderByDesc('vote_results.voted_at')
            ->limit(100)
            ->get()
            ->unique('voter_id') // one entry per voter even across multiple positions
            ->map(fn($row) => [
                'name'  => $row->full_name ?? 'Unknown',
                'class' => $row->class_name ?? '—',
                'ago'   => \Carbon\Carbon::parse($row->voted_at)->diffForHumans(),
            ])
            ->values()
            ->take(20);

        $secondsRemaining = $vote->scheduled_end_at
            ? max(0, (int) now()->diffInSeconds($vote->scheduled_end_at, false))
            : null;

        return response()->json([
            'is_open'           => (bool) $vote->is_open,
            'registered'        => $registeredVoters,
            'voted'             => $votersCast,
            'turnout_pct'       => $turnoutPct,
            'seconds_remaining' => $secondsRemaining,
            'end_at'            => $vote->scheduled_end_at?->toISOString(),
            'class_turnout'     => $classTurnout,
            'positions'         => $positionData,
            'recent_activity'   => $recentActivity,
            'updated_at'        => now()->format('H:i:s'),
        ]);
    }

    public function standaloneResults(Request $request) {
        $this->authorize('view_election_results');
        $elections  = Vote::where(fn($q) => $q->where('is_open', true)->orWhereNotNull('closed_at'))
            ->orderByDesc('id')->get();
        $selectedId = (int) $request->election_id
            ?: Vote::whereNotNull('closed_at')->orderByDesc('id')->value('id')
            ?: Vote::where('is_open', true)->value('id');

        $selectedVote = $selectedId ? Vote::find($selectedId) : null;
        $positions    = collect();
        $totalVotes   = 0;

        if ($selectedVote) {
            $selectedVote->loadCount('positions');
            $positions = $selectedVote->positions()
                ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
                ->get();
            $totalVotes = $positions->sum(fn($p) => $p->candidates->sum('results_count'));
        }

        return view('admin.elections.standalone-results',
            compact('elections', 'selectedVote', 'positions', 'totalVotes'));
    }

    // ── Per-election section pages ─────────────────────────────────────────────

    public function positionsPage(Vote $vote) {
        $this->authorize('manage_elections');
        $positions = $vote->positions()
            ->withCount(['candidates', 'results'])
            ->with([
                'candidates' => fn($q) => $q->withCount('results')->with('student'),
                'rerunElection',
            ])
            ->get();
        $vote->positions_count = $positions->count();
        $totalVotes = $positions->sum('results_count');
        return view('admin.elections.positions', compact('vote', 'positions', 'totalVotes'));
    }

    public function updatePosition(Request $request, VotePosition $position) {
        $this->authorize('manage_elections');
        if ($position->vote->is_open)    return back()->withErrors(['error' => 'Close the election before editing positions.']);
        if ($position->vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be modified.']);
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);
        $position->update($data);
        return back()->with('success', 'Position updated.');
    }

    public function candidatesPage(Vote $vote) {
        $this->authorize('manage_elections');
        $positions = $vote->positions()
            ->withCount('candidates')
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
            ->get();
        $vote->positions_count = $positions->count();
        $filterPositionId = (int) request('position_id');

        $admittedStudents   = $this->candidatePool($vote);
        $excludedByPosition = $positions->mapWithKeys(fn($p) => [
            $p->id => $p->candidates->pluck('student_id')->all(),
        ]);

        return view('admin.elections.candidates',
            compact('vote', 'positions', 'filterPositionId', 'admittedStudents', 'excludedByPosition'));
    }

    public function updateCandidate(Request $request, VoteCandidate $candidate) {
        $this->authorize('manage_elections');
        if ($candidate->position->vote->is_open)     return back()->withErrors(['error' => 'Close the election before editing candidates.']);
        if ($candidate->position->vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be modified.']);
        $data = $request->validate([
            'manifesto'    => 'nullable|string|max:1000',
            'photo'        => 'nullable|image|max:2048',
            'manifesto_qa' => 'nullable|array',
            'manifesto_qa.*.question' => 'required_with:manifesto_qa|string|max:200',
            'manifesto_qa.*.answer'   => 'nullable|string|max:500',
        ]);
        if ($request->hasFile('photo')) {
            if ($candidate->photo) Storage::disk('public')->delete($candidate->photo);
            $data['photo'] = $request->file('photo')->store('elections/candidates', 'public');
        }
        if (!empty($data['manifesto_qa'])) {
            $data['manifesto_qa'] = array_values(array_filter(
                $data['manifesto_qa'],
                fn($pair) => !empty(trim($pair['question'] ?? ''))
            ));
        }
        $candidate->update(array_filter($data, fn($v) => $v !== null));
        return back()->with('success', 'Candidate updated.');
    }

    // ── Edit / Update ─────────────────────────────────────────────────────────

    public function edit(Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->is_open)     return redirect()->route('admin.elections.show', $vote)->with('error', 'Close the election before editing it.');
        if ($vote->published_at) return redirect()->route('admin.elections.show', $vote)->with('error', 'Published elections cannot be edited.');
        return view('admin.elections.edit', compact('vote'));
    }

    public function update(Request $request, Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->is_open)     return redirect()->route('admin.elections.show', $vote)->withErrors(['error' => 'Close the election before editing it.']);
        if ($vote->published_at) return redirect()->route('admin.elections.show', $vote)->withErrors(['error' => 'Published elections cannot be edited.']);
        $data = $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string|max:1000',
            'eligible_voters'    => 'required|in:student,parent,staff,alumni',
            'scheduled_start_at' => 'required|date',
            'scheduled_end_at'   => 'required|date|after:scheduled_start_at',
        ]);
        $vote->update($data);
        $this->audit->log('election.updated', $vote);
        return redirect()->route('admin.elections.show', $vote)->with('success', 'Election updated.');
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->is_open) {
            return back()->withErrors(['delete' => 'Close the election before deleting it.']);
        }
        $totalVotes = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->count();
        if ($totalVotes > 0) {
            return back()->withErrors(['delete' => "Cannot delete — {$totalVotes} vote(s) have already been cast."]);
        }
        $name = $vote->name;
        DB::transaction(function () use ($vote) {
            $vote->positions->each(function ($p) {
                $photos = $p->candidates()->whereNotNull('photo')->pluck('photo')->all();
                if ($photos) Storage::disk('public')->delete($photos);
                $p->candidates()->delete();
            });
            $vote->positions()->delete();
            $vote->delete();
        });
        $this->audit->log('election.deleted', null, null, ['name' => $name]);
        return redirect()->route('admin.elections.index')->with('success', "Election \"{$name}\" deleted.");
    }

    // ── Open / Close / Publish ────────────────────────────────────────────────

    public function toggleOpen(Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be re-opened or closed.']);

        $isOpen = !$vote->is_open;

        $updateData = [
            'is_open'   => $isOpen,
            'opened_at' => $isOpen ? now() : $vote->opened_at,
            'closed_at' => !$isOpen ? now() : null,
        ];

        // Lock the eligible voter count at the moment of opening
        if ($isOpen && $vote->voter_count_at_open === null) {
            $updateData['voter_count_at_open'] = $this->eligibleVoterCount($vote);
        }

        $vote->update($updateData);
        $this->audit->log($isOpen ? 'election.opened' : 'election.closed', $vote);

        // Notify eligible voters when election opens
        if ($isOpen) {
            try {
                $this->notifyEligibleVoters($vote, new ElectionOpenedNotification($vote));
            } catch (\Throwable) { /* non-fatal */ }
        }

        return back()->with('success', $isOpen ? 'Voting is now open.' : 'Voting has been closed.');
    }

    public function publishResults(Vote $vote) {
        $this->authorize('manage_elections');
        $positionsCount = $vote->positions()->count();
        $declaredCount  = $vote->positions()->whereNotNull('declared_at')->count();
        if ($positionsCount === 0) return back()->withErrors(['error' => 'Add at least one position before publishing results.']);
        if ($declaredCount < $positionsCount) return back()->withErrors(['error' => "Declare winners for all positions first — {$declaredCount}/{$positionsCount} declared."]);
        $vote->update(['published_at' => now(), 'published_by' => auth()->id()]);
        $this->audit->log('election.results_published', $vote);

        try {
            $this->notifyEligibleVoters($vote, new ResultsPublishedNotification($vote));
        } catch (\Throwable) { /* non-fatal */ }

        return back()->with('success', 'Results published.');
    }

    // ── Results & Analytics ───────────────────────────────────────────────────

    public function results(Vote $vote) {
        $this->authorize('view_election_results');
        $vote->loadCount('positions');
        $positions = $vote->positions()
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student.class')])
            ->get();
        $totalVotes = $positions->sum(fn($p) => $p->candidates->sum('results_count'));

        // Unique voters who participated
        $votersCast = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->distinct('vote_results.voter_id')
            ->count('vote_results.voter_id');

        $registeredVoters = $vote->voter_count_at_open ?? $this->eligibleVoterCount($vote);
        $turnoutPct = $registeredVoters > 0 ? round(($votersCast / $registeredVoters) * 100, 1) : 0;

        // Class-level breakdown (for student elections)
        $classTurnout = collect();
        if ($vote->eligible_voters === 'student') {
            // Voters subquery
            $votersPerClass = DB::table('vote_results')
                ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
                ->join('students as sv', 'vote_results.voter_id', '=', 'sv.user_id')
                ->where('vote_positions.vote_id', $vote->id)
                ->groupBy('sv.class_id')
                ->selectRaw('sv.class_id, COUNT(DISTINCT vote_results.voter_id) as voted');

            $classTurnout = DB::table('classes')
                ->join('students', 'classes.id', '=', 'students.class_id')
                ->where('students.school_id', $vote->school_id)
                ->where('students.is_active', true)
                ->leftJoinSub($votersPerClass, 'vpc', 'classes.id', '=', 'vpc.class_id')
                ->groupBy('classes.id', 'classes.name')
                ->selectRaw('classes.name as class_name, COUNT(DISTINCT students.id) as total, COALESCE(MAX(vpc.voted), 0) as voted')
                ->orderByDesc('voted')
                ->get()
                ->map(fn($r) => ['class' => $r->class_name, 'voted' => $r->voted, 'total' => $r->total]);
        }

        return view('admin.elections.results',
            compact('vote', 'positions', 'totalVotes', 'votersCast', 'registeredVoters', 'turnoutPct', 'classTurnout'));
    }

    public function resultsExport(Vote $vote) {
        $this->authorize('view_election_results');
        $filename = 'results-' . str($vote->name)->slug() . '.xlsx';
        return Excel::download(new ElectionResultsExport($vote), $filename);
    }

    // ── Full election results PDF (one declaration page per position) ──────────

    public function resultsPdf(Vote $vote) {
        $this->authorize('view_election_results');

        $vote->load(['positions.candidates' => fn($q) => $q->withCount('results')->with(['student.class'])]);
        $school = current_school();

        $positionsData = $vote->positions->map(function (VotePosition $position) {
            $sorted   = $position->candidates->sortByDesc('results_count')->values();
            $posTotal = $sorted->sum('results_count');
            $isTied   = $sorted->count() > 1
                        && $sorted->first()?->results_count === $sorted->get(1)?->results_count
                        && $sorted->first()?->results_count > 0;

            return ['position' => $position, 'sorted' => $sorted, 'posTotal' => $posTotal, 'isTied' => $isTied];
        });

        $registeredVoters = $vote->voter_count_at_open ?? $this->eligibleVoterCount($vote);

        $votersCast = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->distinct('vote_results.voter_id')
            ->count('vote_results.voter_id');

        $turnoutPct = $registeredVoters > 0
            ? round(($votersCast / $registeredVoters) * 100, 1)
            : 0;

        $electionId = strtoupper(substr($vote->name, 0, 3))
                    . '-' . $vote->created_at->format('Y')
                    . '-' . strtoupper(substr(md5($vote->id), 0, 5));

        $qrCode = $this->makeQr(route('admin.elections.results', $vote));

        $pdf = Pdf::loadView('admin.elections.election-results-pdf', compact(
            'vote', 'school', 'positionsData',
            'registeredVoters', 'votersCast', 'turnoutPct', 'electionId', 'qrCode'
        ))->setPaper('A4', 'portrait');

        $filename = 'results-' . str($vote->name)->slug() . '.pdf';
        return $pdf->download($filename);
    }

    // ── Position result PDF ───────────────────────────────────────────────────

    public function positionResultsPdf(VotePosition $position) {
        $this->authorize('view_election_results');
        $position->load(['vote', 'candidates' => fn($q) => $q->withCount('results')->with(['student.class'])]);
        $sorted   = $position->candidates->sortByDesc('results_count')->values();
        $posTotal = $sorted->sum('results_count');
        $isTied   = $sorted->count() > 1
                    && $sorted->first()?->results_count === $sorted->get(1)?->results_count
                    && $sorted->first()?->results_count > 0;
        $school   = current_school();
        $vote     = $position->vote;

        $registeredVoters = $vote->voter_count_at_open ?? $this->eligibleVoterCount($vote);

        $votersCast = DB::table('vote_results')
            ->join('vote_positions', 'vote_results.vote_position_id', '=', 'vote_positions.id')
            ->where('vote_positions.vote_id', $vote->id)
            ->distinct('vote_results.voter_id')
            ->count('vote_results.voter_id');

        $turnoutPct = $registeredVoters > 0
            ? round(($votersCast / $registeredVoters) * 100, 1)
            : 0;

        $electionId = strtoupper(substr($vote->name, 0, 3))
                    . '-' . $vote->created_at->format('Y')
                    . '-' . strtoupper(substr(md5($vote->id), 0, 5));

        $qrCode = $this->makeQr(route('admin.elections.results', $vote));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.elections.position-results-pdf', compact(
            'position', 'sorted', 'posTotal', 'isTied', 'school', 'vote',
            'registeredVoters', 'votersCast', 'turnoutPct', 'electionId', 'qrCode'
        ))->setPaper('A4', 'portrait');

        $filename = 'results-' . str($vote->name)->slug() . '-' . str($position->name)->slug() . '.pdf';
        return $pdf->download($filename);
    }

    // ── Declare winner ────────────────────────────────────────────────────────

    public function declarePosition(VotePosition $position) {
        $this->authorize('manage_elections');
        $position->load('vote');
        if ($position->vote->is_open)     return back()->withErrors(['declare' => 'Close the election before declaring results.']);
        if ($position->vote->published_at) return back()->withErrors(['declare' => 'Results are already published and locked.']);

        $position->load(['candidates' => fn($q) => $q->withCount('results')]);
        $sorted = $position->candidates->sortByDesc('results_count');
        $winner = $sorted->first();
        if (!$winner) {
            return back()->withErrors(['declare' => 'Cannot declare — no candidates have been added to this position.']);
        }

        // Refuse if top two are tied
        $second = $sorted->skip(1)->first();
        if ($second && $winner->results_count === $second->results_count && $winner->results_count > 0) {
            return back()->withErrors(['declare' => 'Cannot declare — top two candidates are tied. Create a re-run election first.']);
        }

        $position->update(['winner_candidate_id' => $winner->id, 'declared_at' => now()]);
        $this->audit->log('election.position_declared', $position);
        return back()->with('success', "Winner declared for \"{$position->name}\".");
    }

    // ── Tie re-run ────────────────────────────────────────────────────────────

    public function createRerun(VotePosition $position) {
        $this->authorize('manage_elections');
        $position->load(['vote', 'candidates' => fn($q) => $q->withCount('results')->with('student')]);
        $vote = $position->vote;

        // Verify it's actually tied
        $sorted = $position->candidates->sortByDesc('results_count')->values();
        $isTied = $sorted->count() > 1
            && $sorted->first()?->results_count === $sorted->get(1)?->results_count
            && $sorted->first()?->results_count > 0;
        if (!$isTied) return back()->withErrors(['rerun' => 'Cannot create a re-run — the top candidates for this position are not tied.']);

        // Don't allow duplicates
        if (Vote::where('rerun_of_position_id', $position->id)->exists()) {
            return back()->withErrors(['rerun' => 'A re-run election already exists for this position.']);
        }

        $schoolId = auth()->user()->school_id;

        DB::transaction(function () use ($vote, $position, $sorted, $schoolId) {
            $rerun = Vote::create([
                'name'               => $vote->name . ' — Re-run (' . $position->name . ')',
                'description'        => 'Re-run for tied position: ' . $position->name,
                'eligible_voters'    => $vote->eligible_voters,
                'scheduled_start_at' => now()->addHour(),
                'scheduled_end_at'   => now()->addDay(),
                'created_by'         => auth()->id(),
                'school_id'          => $schoolId,
                'rerun_of_position_id' => $position->id,
            ]);

            $newPosition = $rerun->positions()->create([
                'name'      => $position->name,
                'school_id' => $schoolId,
            ]);

            // Only carry tied candidates forward
            $topScore = $sorted->first()->results_count;
            foreach ($sorted->where('results_count', $topScore) as $candidate) {
                $newPosition->candidates()->create([
                    'student_id'   => $candidate->student_id,
                    'manifesto'    => $candidate->manifesto,
                    'manifesto_qa' => $candidate->manifesto_qa,
                    'photo'        => $candidate->photo,
                    'school_id'    => $schoolId,
                ]);
            }
        });

        $this->audit->log('election.rerun_created', $position);
        return redirect()->route('admin.elections.index')
            ->with('success', "Re-run election created for \"{$position->name}\".");
    }

    // ── Clone election ────────────────────────────────────────────────────────

    public function clone(Vote $vote) {
        $this->authorize('manage_elections');
        $vote->load('positions.candidates');
        $schoolId = auth()->user()->school_id;

        DB::transaction(function () use ($vote, $schoolId) {
            $clone = Vote::create([
                'name'               => $vote->name . ' (Copy)',
                'description'        => $vote->description,
                'eligible_voters'    => $vote->eligible_voters,
                'scheduled_start_at' => now()->addDay(),
                'scheduled_end_at'   => now()->addDays(8),
                'created_by'         => auth()->id(),
                'school_id'          => $schoolId,
            ]);

            foreach ($vote->positions as $position) {
                $newPosition = $clone->positions()->create([
                    'name'        => $position->name,
                    'description' => $position->description,
                    'school_id'   => $schoolId,
                ]);

                foreach ($position->candidates as $candidate) {
                    $newPosition->candidates()->create([
                        'student_id'   => $candidate->student_id,
                        'manifesto'    => $candidate->manifesto,
                        'manifesto_qa' => $candidate->manifesto_qa,
                        'photo'        => $candidate->photo,
                        'school_id'    => $schoolId,
                    ]);
                }
            }
        });

        $this->audit->log('election.cloned', $vote);
        return redirect()->route('admin.elections.index')
            ->with('success', "Election cloned as \"{$vote->name} (Copy)\".");
    }

    // ── Bulk candidate import ─────────────────────────────────────────────────

    public function importCandidates(Request $request, Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->is_open)     return back()->withErrors(['error' => 'Close the election before importing candidates.']);
        if ($vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be modified.']);

        $request->validate([
            'csv_file'    => 'required|file|mimes:csv,txt|max:512',
            'position_id' => 'required|exists:vote_positions,id',
        ]);

        $position = VotePosition::findOrFail($request->position_id);
        if ($position->vote_id !== $vote->id) return back()->withErrors(['error' => 'The selected position does not belong to this election.']);

        $file     = $request->file('csv_file');
        $handle   = fopen($file->getRealPath(), 'r');
        $header   = fgetcsv($handle); // skip header row
        $schoolId = auth()->user()->school_id;
        $imported = 0;
        $skipped  = [];

        while (($row = fgetcsv($handle)) !== false) {
            $studentId = trim($row[0] ?? '');
            if (!$studentId) continue;

            $student = Student::where('student_id', $studentId)
                ->orWhere('id', $studentId)
                ->first();

            if (!$student) { $skipped[] = $studentId . ' (not found)'; continue; }

            $exists = VoteCandidate::where('vote_position_id', $position->id)
                ->where('student_id', $student->id)->exists();
            if ($exists) { $skipped[] = $student->full_name . ' (duplicate)'; continue; }

            $position->candidates()->create([
                'student_id' => $student->id,
                'school_id'  => $schoolId,
                'manifesto'  => trim($row[1] ?? ''),
            ]);
            $imported++;
        }
        fclose($handle);

        $msg = "{$imported} candidate(s) imported.";
        if ($skipped) $msg .= ' Skipped: ' . implode(', ', $skipped) . '.';

        return back()->with('success', $msg);
    }

    // ── Audit log ─────────────────────────────────────────────────────────────

    public function auditLog(Vote $vote) {
        $this->authorize('manage_elections');
        $posIds       = $vote->positions()->pluck('id');
        $candidateIds = VoteCandidate::whereIn('vote_position_id', $posIds)->pluck('id');

        $logs = DB::table('audit_logs')
            ->where(function ($q) use ($vote) {
                $q->where('model_type', 'App\Models\Vote')
                  ->where('model_id', $vote->id);
            })
            ->orWhere(function ($q) use ($posIds) {
                $q->where('model_type', 'App\Models\VotePosition')
                  ->whereIn('model_id', $posIds);
            })
            ->orWhere(function ($q) use ($candidateIds) {
                $q->where('model_type', 'App\Models\VoteCandidate')
                  ->whereIn('model_id', $candidateIds);
            })
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        return view('admin.elections.audit-log', compact('vote', 'logs'));
    }

    // ── Candidate voter lists ─────────────────────────────────────────────────

    public function candidateVoters(VoteCandidate $candidate) {
        $this->authorize('manage_elections');

        $position = $candidate->position()->with('vote')->firstOrFail();
        $vote     = $position->vote;

        if (!$position->declared_at) return redirect()->route('admin.elections.positions.index', $vote)->withErrors(['error' => 'Results have not been declared for this position yet.']);

        $voters = DB::table('vote_results')
            ->where('vote_candidate_id', $candidate->id)
            ->join('users', 'vote_results.voter_id', '=', 'users.id')
            ->leftJoin('students', 'users.id', '=', 'students.user_id')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->select(
                'users.id as user_id',
                'users.name',
                'users.email',
                'students.index_number',
                'classes.name as class_name',
                'vote_results.voted_at',
            )
            ->orderBy('classes.name')
            ->orderBy('users.name')
            ->paginate(30)
            ->withQueryString();

        // Total votes for this position (for percentage display)
        $positionTotal = DB::table('vote_results')
            ->where('vote_position_id', $position->id)
            ->count();

        $vote->positions_count = $vote->positions()->count();

        return view('admin.elections.candidate-voters', compact(
            'candidate', 'position', 'vote', 'voters', 'positionTotal'
        ));
    }

    public function candidateVotersExcel(VoteCandidate $candidate)
    {
        $this->authorize('manage_elections');

        $position = $candidate->position()->with('vote')->firstOrFail();
        if (!$position->declared_at) return back()->withErrors(['error' => 'Results have not been declared for this position yet.']);

        $candidateName = $candidate->student?->full_name ?? 'candidate';
        $filename = 'voters-' . str($candidateName)->slug() . '-' . str($position->name)->slug() . '.xlsx';

        return Excel::download(
            new CandidateVotersExport($candidate),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function candidateVotersPdf(VoteCandidate $candidate)
    {
        $this->authorize('manage_elections');

        $position = $candidate->position()->with(['vote', 'candidates.student.class'])->firstOrFail();
        if (!$position->declared_at) return back()->withErrors(['error' => 'Results have not been declared for this position yet.']);

        $vote = $position->vote;

        $voters = DB::table('vote_results')
            ->where('vote_candidate_id', $candidate->id)
            ->join('users', 'vote_results.voter_id', '=', 'users.id')
            ->leftJoin('students', 'users.id', '=', 'students.user_id')
            ->leftJoin('classes', 'students.class_id', '=', 'classes.id')
            ->select('users.name', 'users.email', 'students.index_number', 'classes.name as class_name', 'vote_results.voted_at')
            ->orderBy('classes.name')
            ->orderBy('users.name')
            ->get();

        $voteCount     = $voters->count();
        $positionTotal = DB::table('vote_results')->where('vote_position_id', $position->id)->count();
        $pct           = $positionTotal > 0 ? round(($voteCount / $positionTotal) * 100, 1) : 0;
        $school        = current_school();
        $electionId    = strtoupper(substr($vote->name, 0, 3))
                       . '-' . $vote->created_at->format('Y')
                       . '-' . strtoupper(substr(md5($vote->id), 0, 5));

        $candidateName = $candidate->student?->full_name ?? 'candidate';
        $filename = 'voters-' . str($candidateName)->slug() . '-' . str($position->name)->slug() . '.pdf';

        $pdf = Pdf::loadView('admin.elections.candidate-voters-pdf', compact(
            'candidate', 'position', 'vote', 'voters', 'voteCount', 'positionTotal', 'pct',
            'school', 'electionId'
        ))->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    // ── Position / Candidate CRUD ─────────────────────────────────────────────

    public function storePosition(Request $request, Vote $vote) {
        $this->authorize('manage_elections');
        if ($vote->is_open)     return back()->withErrors(['error' => 'Close the election before adding positions.']);
        if ($vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be modified.']);
        $data = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:500']);
        $vote->positions()->create(array_merge($data, ['school_id' => auth()->user()->school_id]));
        return back()->with('success', 'Position added.');
    }

    public function destroyPosition(VotePosition $position) {
        $this->authorize('manage_elections');
        if ($position->vote->is_open)     return back()->withErrors(['delete' => 'Close the election before removing positions.']);
        if ($position->vote->published_at) return back()->withErrors(['delete' => 'Published elections cannot be modified.']);
        if ($position->results()->exists()) {
            return back()->withErrors(['delete' => 'Cannot remove — votes have been cast for this position.']);
        }
        $position->candidates()->delete();
        $position->delete();
        return back()->with('success', 'Position removed.');
    }

    public function storeCandidate(Request $request, VotePosition $position) {
        $this->authorize('manage_elections');
        if ($position->vote->is_open)     return back()->withErrors(['error' => 'Close the election before adding candidates.']);
        if ($position->vote->published_at) return back()->withErrors(['error' => 'Published elections cannot be modified.']);
        $data = $request->validate([
            'student_id'  => [
                'required', 'exists:students,id',
                \Illuminate\Validation\Rule::unique('vote_candidates', 'student_id')
                    ->where('vote_position_id', $position->id),
            ],
            'manifesto'    => 'nullable|string|max:1000',
            'photo'        => 'nullable|image|max:2048',
            'manifesto_qa' => 'nullable|array',
            'manifesto_qa.*.question' => 'required_with:manifesto_qa|string|max:200',
            'manifesto_qa.*.answer'   => 'nullable|string|max:500',
        ], [
            'student_id.unique' => 'This student is already a candidate for "' . $position->name . '".',
        ]);
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('elections/candidates', 'public');
        }
        // Strip Q&A pairs where both question and answer are blank
        if (!empty($data['manifesto_qa'])) {
            $data['manifesto_qa'] = array_values(array_filter(
                $data['manifesto_qa'],
                fn($pair) => !empty(trim($pair['question'] ?? ''))
            ));
            if (empty($data['manifesto_qa'])) unset($data['manifesto_qa']);
        }
        $data['school_id'] = auth()->user()->school_id;
        $position->candidates()->create($data);
        return back()->with('success', 'Candidate added successfully.');
    }

    public function destroyCandidate(VoteCandidate $candidate) {
        $this->authorize('manage_elections');
        if ($candidate->position->vote->is_open)     return back()->withErrors(['delete' => 'Close the election before removing candidates.']);
        if ($candidate->position->vote->published_at) return back()->withErrors(['delete' => 'Published elections cannot be modified.']);
        if ($candidate->results()->exists()) {
            return back()->withErrors(['delete' => 'Cannot remove — votes exist for this candidate.']);
        }
        if ($candidate->photo) Storage::disk('public')->delete($candidate->photo);
        $candidate->delete();
        return back()->with('success', 'Candidate removed.');
    }

    // ── Staff / alumni voting ─────────────────────────────────────────────────

    public function showCastVote(Vote $vote) {
        $voterType = $this->resolveVoterType(auth()->user());
        abort_unless($vote->is_open && $vote->eligible_voters === $voterType, 403);
        $positions = $vote->positions()->with(['candidates.student'])->get();
        $myVotes   = VoteResult::where('voter_id', auth()->id())
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->pluck('vote_position_id');
        return view('admin.elections.cast', compact('vote', 'positions', 'myVotes'));
    }

    public function castVote(Request $request, Vote $vote) {
        $user      = auth()->user();
        $voterType = $this->resolveVoterType($user);
        abort_unless($vote->is_open && $vote->eligible_voters === $voterType, 403);
        $request->validate(['votes' => 'required|array', 'votes.*' => 'required|integer']);

        // Verify every submitted positionId belongs to this election
        // and every candidateId belongs to the corresponding position
        $validPositionIds = $vote->positions()->pluck('id')->all();
        foreach ($request->votes as $positionId => $candidateId) {
            abort_unless(in_array((int) $positionId, $validPositionIds, true), 403, 'Invalid position.');
            abort_unless(
                VoteCandidate::where('id', $candidateId)->where('vote_position_id', $positionId)->exists(),
                403, 'Invalid candidate for this position.'
            );
        }

        DB::transaction(function () use ($request, $user) {
            foreach ($request->votes as $positionId => $candidateId) {
                VoteResult::firstOrCreate(
                    ['vote_position_id' => $positionId, 'voter_id' => $user->id],
                    [
                        'school_id'         => $user->school_id,
                        'vote_candidate_id' => $candidateId,
                        'voter_id'          => $user->id,
                        'voted_at'          => now(),
                    ]
                );
            }
        });

        return redirect()->route('admin.elections.index')->with('success', 'Your vote has been cast.');
    }

    // ── Internal helpers ──────────────────────────────────────────────────────

    /**
     * Who can stand. Alumni elections: former students who are now active alumni
     * (a candidate is linked to a student record). Otherwise: admitted students.
     */
    private function candidatePool(?Vote $vote)
    {
        if ($vote?->eligible_voters === 'alumni') {
            $ids = \App\Models\Alumni::where('status', \App\Models\Alumni::STATUS_ACTIVE)->whereNotNull('student_id')->pluck('student_id');

            return Student::whereIn('id', $ids)->with('class')->orderBy('full_name')->get();
        }

        return Student::admitted()->with('class')->orderBy('full_name')->get();
    }

    private function notifyEligibleVoters(Vote $vote, $notification): void
    {
        $query = match($vote->eligible_voters) {
            'student' => User::whereHas('student', fn($q) => $q->where('is_active', true)->admitted()),
            'parent'  => User::where('role', 'parent'),
            'staff'   => User::where('role', 'staff'),
            'alumni'  => User::where('role', 'alumni'),
            default   => User::whereRaw('1=0'),
        };

        $query->where('school_id', $vote->school_id)
              ->chunkById(100, function ($users) use ($notification) {
                  foreach ($users as $user) {
                      $user->notify(clone $notification);
                  }
              });
    }
}
