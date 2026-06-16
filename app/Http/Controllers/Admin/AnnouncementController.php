<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('send_announcements');

        $now   = now();
        $query = Announcement::with('createdBy')
            ->orderByDesc('is_urgent')          // urgent always first
            ->orderByDesc('published_at');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn($sq) => $sq->where('title', 'like', "%{$q}%")
                                        ->orWhere('content', 'like', "%{$q}%"));
        }

        if ($request->filled('audience') && $request->audience !== 'all') {
            $query->where('audience', $request->audience);
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'active'    => $query->where('published_at', '<=', $now)
                                     ->where(fn($sq) => $sq->whereNull('expires_at')->orWhere('expires_at', '>', $now)),
                'scheduled' => $query->where(fn($sq) => $sq->where('published_at', '>', $now)->orWhereNull('published_at')),
                'expired'   => $query->where('expires_at', '<', $now),
                'urgent'    => $query->where('is_urgent', true),
                default     => null,
            };
        }

        $announcements = $query->paginate(config('school-erp.pagination', 20))->withQueryString();

        // Stats for the bar
        $stats = [
            'total'     => Announcement::count(),
            'active'    => Announcement::where('published_at', '<=', $now)
                            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))->count(),
            'scheduled' => Announcement::where(fn($q) => $q->where('published_at', '>', $now)->orWhereNull('published_at'))->count(),
            'urgent'    => Announcement::where('is_urgent', true)->count(),
            'expired'   => Announcement::where('expires_at', '<', $now)->count(),
        ];

        return view('admin.communication.announcements.index', compact('announcements', 'stats'));
    }

    public function create()
    {
        $this->authorize('send_announcements');
        return view('admin.communication.announcements.create');
    }

    public function store(Request $request)
    {
        $this->authorize('send_announcements');

        $validated = $request->validate([
            'title'        => 'required|string|max:200',
            'content'      => 'required|string',
            'audience'     => 'required|in:all,students,staff,parents,alumni',
            'published_at' => 'nullable|date',
            'expires_at'   => 'nullable|date|after:published_at',
            'send_sms'     => 'boolean',
            'send_email'   => 'boolean',
            'is_urgent'    => 'boolean',
        ]);

        Announcement::create(array_merge($validated, [
            'created_by'   => auth()->id(),
            'published_at' => $validated['published_at'] ?? now(),
            'send_sms'     => $request->boolean('send_sms'),
            'send_email'   => $request->boolean('send_email'),
            'is_urgent'    => $request->boolean('is_urgent'),
        ]));

        return redirect()->route('admin.communication.announcements.index')
            ->with('success', 'Announcement published successfully.');
    }

    public function show(Announcement $announcement)
    {
        $this->authorize('send_announcements');
        return view('admin.communication.announcements.show', compact('announcement'));
    }

    public function edit(Announcement $announcement)
    {
        $this->authorize('send_announcements');
        return view('admin.communication.announcements.edit', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $this->authorize('send_announcements');

        $validated = $request->validate([
            'title'        => 'required|string|max:200',
            'content'      => 'required|string',
            'audience'     => 'required|in:all,students,staff,parents,alumni',
            'published_at' => 'nullable|date',
            'expires_at'   => 'nullable|date',
            'send_sms'     => 'boolean',
            'send_email'   => 'boolean',
            'is_urgent'    => 'boolean',
        ]);

        $announcement->update(array_merge($validated, [
            'send_sms'   => $request->boolean('send_sms'),
            'send_email' => $request->boolean('send_email'),
            'is_urgent'  => $request->boolean('is_urgent'),
        ]));

        return redirect()->route('admin.communication.announcements.index')
            ->with('success', 'Announcement updated.');
    }

    public function duplicate(Announcement $announcement)
    {
        $this->authorize('send_announcements');

        $copy = $announcement->replicate(['published_at', 'expires_at']);
        $copy->title        = 'Copy of ' . $announcement->title;
        $copy->published_at = null;
        $copy->created_by   = auth()->id();
        $copy->save();

        return redirect()->route('admin.communication.announcements.edit', $copy)
            ->with('success', 'Announcement duplicated. Update it and publish when ready.');
    }

    public function destroy(Announcement $announcement)
    {
        $this->authorize('send_announcements');
        $announcement->delete();
        return back()->with('success', 'Announcement deleted.');
    }
}

