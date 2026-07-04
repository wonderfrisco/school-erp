<?php
namespace App\Http\Controllers\Student;
use App\Enums\AdmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\{Vote, VoteResult};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VotingController extends Controller {

    private function guard() { return auth('student_portal'); }

    public function index() {
        $user     = $this->guard()->user();
        $schoolId = $user->school_id;
        $student  = $user->studentProfile;

        if (!$student || $student->admission_status !== AdmissionStatus::Admitted->value) {
            return view('student.voting.index', [
                'open'               => collect(),
                'upcoming'           => collect(),
                'published'          => collect(),
                'myVotedPositionIds' => [],
                'notAdmitted'        => true,
            ]);
        }

        $open = Vote::where('is_open', true)
            ->where('eligible_voters', 'student')
            ->with('positions')->get();

        $upcoming = Vote::where('is_open', false)
            ->whereNull('closed_at')
            ->whereNull('published_at')
            ->where('eligible_voters', 'student')
            ->where('scheduled_start_at', '>', now())
            ->orderBy('scheduled_start_at')
            ->get();

        $published = Vote::where('eligible_voters', 'student')
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->get();

        $voterId = $this->guard()->id();
        $myVotedPositionIds = VoteResult::where('voter_id', $voterId)
            ->where('school_id', $schoolId)
            ->pluck('vote_position_id')
            ->all();

        return view('student.voting.index', compact('open', 'upcoming', 'published', 'myVotedPositionIds'));
    }

    public function show(Vote $vote) {
        abort_unless($vote->is_open && $vote->eligible_voters === 'student', 403, 'This election is not open for students.');

        $student = $this->guard()->user()->studentProfile;
        abort_unless($student && $student->is_active, 403, 'Your student account is not active.');
        abort_unless($student->admission_status === AdmissionStatus::Admitted->value, 403, 'Voting is only available for admitted students.');

        $positions = $vote->positions()->with(['candidates.student'])->get();
        $myVotes   = VoteResult::where('voter_id', $this->guard()->id())
            ->where('school_id', $this->guard()->user()->school_id)
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->pluck('vote_position_id');

        return view('student.voting.show', compact('vote', 'positions', 'myVotes'));
    }

    public function cast(Request $request, Vote $vote) {
        abort_unless($vote->is_open && $vote->eligible_voters === 'student', 403);

        $student = $this->guard()->user()->studentProfile;
        abort_unless($student && $student->is_active, 403, 'Your student account is not active.');
        abort_unless($student->admission_status === AdmissionStatus::Admitted->value, 403, 'Voting is only available for admitted students.');

        $request->validate([
            'votes'   => 'required|array',
            'votes.*' => 'required|integer',
        ]);

        $validPositionIds = $vote->positions()->pluck('id')->all();
        foreach ($request->votes as $positionId => $candidateId) {
            abort_unless(in_array((int) $positionId, $validPositionIds, true), 403, 'Invalid position.');
            abort_unless(
                \App\Models\VoteCandidate::where('id', $candidateId)->where('vote_position_id', $positionId)->exists(),
                403, 'Invalid candidate for this position.'
            );
        }

        $voterId  = $this->guard()->id();
        $schoolId = $this->guard()->user()->school_id;

        DB::transaction(function () use ($request, $voterId, $schoolId) {
            foreach ($request->votes as $positionId => $candidateId) {
                VoteResult::firstOrCreate(
                    ['vote_position_id' => $positionId, 'voter_id' => $voterId],
                    [
                        'school_id'         => $schoolId,
                        'vote_candidate_id' => $candidateId,
                        'voter_id'          => $voterId,
                        'voted_at'          => now(),
                    ]
                );
            }
        });

        return redirect()->route('student.voting.voted', $vote)
            ->with('success', 'Your vote has been recorded successfully.');
    }

    public function results(Vote $vote) {
        abort_unless($vote->eligible_voters === 'student', 403);
        abort_unless($vote->published_at, 403, 'Results have not been published yet.');

        $positions  = $vote->positions()
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
            ->get();
        $totalVotes = $positions->sum(fn($p) => $p->candidates->sum('results_count'));

        return view('student.voting.results', compact('vote', 'positions', 'totalVotes'));
    }

    public function voted(Vote $vote) {
        abort_unless($vote->eligible_voters === 'student', 403);

        $voterId   = $this->guard()->id();
        $positions = $vote->positions()->with(['candidates.student'])->get();

        $myResults = VoteResult::where('voter_id', $voterId)
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->with('candidate.student')
            ->get()
            ->keyBy('vote_position_id');

        abort_if($myResults->isEmpty(), 403, 'No votes found.');

        return view('student.voting.voted', compact('vote', 'positions', 'myResults'));
    }
}
