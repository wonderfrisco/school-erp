<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\School;
use App\Models\Vote;
use App\Models\VoteCandidate;
use App\Models\VoteResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Alumni elections (eligible_voters = alumni). One vote per position per alumni login. */
class ElectionController extends Controller
{
    public function index(Request $request, School $school): View
    {
        $voterId = $this->alumni($request)->user_id;

        $base = fn () => Vote::where('eligible_voters', 'alumni');

        return view('alumni.elections.index', [
            'school'    => $school,
            'open'      => $base()->where('is_open', true)->withCount('positions')->get(),
            'upcoming'  => $base()->where('is_open', false)->whereNull('closed_at')->whereNull('published_at')
                               ->where('scheduled_start_at', '>', now())->orderBy('scheduled_start_at')->get(),
            'published' => $base()->whereNotNull('published_at')->orderByDesc('published_at')->limit(10)->get(),
            'votedIds'  => $voterId
                ? VoteResult::where('voter_id', $voterId)->join('vote_positions', 'vote_positions.id', '=', 'vote_results.vote_position_id')
                    ->distinct()->pluck('vote_positions.vote_id')->all()
                : [],
        ]);
    }

    public function show(Request $request, School $school, Vote $vote): View
    {
        abort_unless($vote->eligible_voters === 'alumni' && $vote->is_open, 404);

        $positions = $vote->positions()->with('candidates.student:id,full_name')->get();
        $myVotes   = VoteResult::where('voter_id', $this->alumni($request)->user_id)
            ->whereIn('vote_position_id', $positions->pluck('id'))
            ->with('candidate.student:id,full_name')
            ->get()->keyBy('vote_position_id');

        return view('alumni.elections.show', compact('school', 'vote', 'positions', 'myVotes'));
    }

    public function cast(Request $request, School $school, Vote $vote): RedirectResponse
    {
        abort_unless($vote->eligible_voters === 'alumni' && $vote->is_open, 404);
        $alumni = $this->alumni($request);
        abort_unless($alumni->user_id && $alumni->status === Alumni::STATUS_ACTIVE, 403);

        $data = $request->validate(['votes' => 'required|array', 'votes.*' => 'required|integer']);

        $validPositions = $vote->positions()->pluck('id')->all();
        foreach ($data['votes'] as $positionId => $candidateId) {
            abort_unless(in_array((int) $positionId, $validPositions, true), 422, 'Invalid position.');
            abort_unless(VoteCandidate::where('id', $candidateId)->where('vote_position_id', $positionId)->exists(), 422, 'Invalid candidate.');
        }

        DB::transaction(function () use ($data, $alumni) {
            foreach ($data['votes'] as $positionId => $candidateId) {
                // firstOrCreate + the unique index: a second vote for the same position is ignored.
                VoteResult::firstOrCreate(
                    ['vote_position_id' => $positionId, 'voter_id' => $alumni->user_id],
                    ['school_id' => $alumni->school_id, 'vote_candidate_id' => $candidateId, 'voted_at' => now()]
                );
            }
        });

        return redirect()->route('alumni.elections.show', [$school->slug, $vote])->with('success', 'Thank you — your vote has been recorded.');
    }

    public function results(Request $request, School $school, Vote $vote): View
    {
        abort_unless($vote->eligible_voters === 'alumni' && $vote->published_at, 404);

        $positions = $vote->positions()
            ->with(['candidates' => fn ($q) => $q->withCount('results')->with('student:id,full_name')])
            ->get();

        return view('alumni.elections.results', compact('school', 'vote', 'positions'));
    }

    private function alumni(Request $request): Alumni
    {
        return $request->attributes->get('alumni');
    }
}
