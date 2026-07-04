<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterComment;
use App\Services\LetterActivityService;
use Illuminate\Http\Request;

class LetterCommentController extends Controller
{
    public function __construct(private LetterActivityService $activity) {}

    public function store(Request $request, Letter $letter)
    {
        $this->authorize('view_letters');
        $request->validate([
            'body'     => 'required|string|max:5000',
            'mentions' => 'nullable|array',
            'mentions.*' => 'integer|exists:users,id',
        ]);

        $comment = $letter->comments()->create([
            'school_id' => $letter->school_id,
            'user_id'   => auth()->id(),
            'body'      => $request->body,
            'mentions'  => $request->mentions ?? [],
        ]);

        $this->activity->logComment($letter, $comment->id);

        if ($request->expectsJson()) {
            $comment->load('user');
            return response()->json([
                'id'         => $comment->id,
                'body'       => $comment->body,
                'user'       => $comment->user?->name,
                'avatar'     => strtoupper(substr($comment->user?->name ?? 'U', 0, 1)),
                'created_at' => $comment->created_at->diffForHumans(),
            ]);
        }

        return back()->with('success', 'Comment added.');
    }

    public function destroy(Letter $letter, LetterComment $comment)
    {
        $this->authorize('manage_letters');
        if ($comment->user_id !== auth()->id() && !auth()->user()->hasAnyRole(['school_admin', 'headmaster'])) {
            abort(403);
        }
        $comment->delete();
        return back()->with('success', 'Comment deleted.');
    }
}
