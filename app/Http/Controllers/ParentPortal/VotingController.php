<?php
namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\{Vote, VoteResult};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VotingController extends Controller
{
    private function guard() { return auth('parent_portal'); }

    public function index()
    {
        $open = Vote::where('is_open', true)
            ->where('eligible_voters', 'parent')
            ->with('positions')->get();

        $upcoming = Vote::where('is_open', false)
            ->whereNull('closed_at')
            ->whereNull('published_at')
            ->where('eligible_voters', 'parent')
            ->where('scheduled_start_at', '>', now())
            ->orderBy('scheduled_start_at')
            ->get();

        $published = Vote::where('eligible_voters', 'parent')
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->get();

        $voterId = $this->guard()->id();
        $myVotedPositionIds = VoteResult::where('voter_id', $voterId)
            ->pluck('vote_position_id')
            ->all();

        return view('parent.voting.index', compact('open', 'upcoming', 'published', 'myVotedPositionIds'));
    }

    public function show(Vote $vote)
    {
        abort_unless($vote->is_open && $vote->eligible_voters === 'parent', 403, 'This election is not open for parents.');
        $positions = $vote->positions()->with(['candidates.student'])->get();
        $myVotes   = VoteResult::where('voter_id', $this->guard()->id())
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->pluck('vote_position_id');
        return view('parent.voting.show', compact('vote', 'positions', 'myVotes'));
    }

    public function results(Vote $vote)
    {
        abort_unless($vote->eligible_voters === 'parent', 403);
        abort_unless($vote->published_at, 403, 'Results have not been published yet.');

        $positions  = $vote->positions()
            ->with(['candidates' => fn($q) => $q->withCount('results')->with('student')])
            ->get();
        $totalVotes = $positions->sum(fn($p) => $p->candidates->sum('results_count'));

        return view('parent.voting.results', compact('vote', 'positions', 'totalVotes'));
    }

    public function cast(Request $request, Vote $vote)
    {
        abort_unless($vote->is_open && $vote->eligible_voters === 'parent', 403);
        $user = $this->guard()->user();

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

        return redirect()->route('parent.voting.voted', $vote)
            ->with('success', 'Your vote has been recorded successfully.');
    }

    public function voted(Vote $vote)
    {
        abort_unless($vote->eligible_voters === 'parent', 403);

        $voterId   = $this->guard()->id();
        $positions = $vote->positions()->with(['candidates.student'])->get();

        $myResults = VoteResult::where('voter_id', $voterId)
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->with('candidate.student')
            ->get()
            ->keyBy('vote_position_id');

        abort_if($myResults->isEmpty(), 403, 'No votes found.');

        return view('parent.voting.voted', compact('vote', 'positions', 'myResults'));
    }
}
