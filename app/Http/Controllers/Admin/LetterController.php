<?php
namespace App\Http\Controllers\Admin;

use App\Events\LetterStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLetterRequest;
use App\Http\Requests\Admin\UpdateLetterRequest;
use App\Models\Letter;
use App\Models\LetterResponseHistory;
use App\Models\LetterWatcher;
use App\Services\AuditService;
use App\Services\LetterActivityService;
use App\Services\LetterClassificationService;
use App\Services\LetterPdfService;
use App\Services\LetterRoutingService;
use App\Services\LetterSlaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class LetterController extends Controller
{
    public function __construct(
        private AuditService               $audit,
        private LetterActivityService      $activity,
        private LetterClassificationService $classifier,
        private LetterRoutingService       $routing,
        private LetterSlaService           $sla,
        private LetterPdfService           $pdf,
    ) {}

    // ── INDEX ────────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $this->authorize('view_letters');

        $letters = Letter::with(['assignedTo:id,name'])
            ->withCount(['watchers', 'attachments'])
            ->latest()
            ->get();

        $categories = Letter::categories();
        $closed     = ['responded', 'approved', 'rejected', 'archived'];

        // One flat, view-ready record per letter — the page filters, sorts,
        // groups and previews client-side from this.
        $lettersJson = $letters->map(fn (Letter $l) => [
            'id'          => $l->id,
            'ref'         => $l->reference_number,
            'subject'     => $l->subject,
            'snippet'     => $l->confidential ? null : Str::limit(trim(preg_replace('/\s+/', ' ', (string) $l->description)), 160),
            'type'        => $l->letter_type,
            'category'    => $l->letter_category ?? 'other',
            'categoryLbl' => $categories[$l->letter_category] ?? 'Other',
            'priority'    => $l->priority,
            'status'      => $l->status,
            'open'        => !in_array($l->status, $closed, true),
            'sender'      => $l->sender_name,
            'senderType'  => str_replace('_', ' ', $l->sender_type),
            'phone'       => $l->confidential ? null : $l->sender_phone,
            'email'       => $l->confidential ? null : $l->sender_email,
            'received'    => $l->received_date?->toDateString(),
            'created'     => $l->created_at?->toIso8601String(),
            'sla'         => $l->sla_deadline?->toIso8601String(),
            'overdue'     => (bool) $l->is_overdue,
            'assigneeId'  => $l->assigned_to,
            'assignee'    => $l->assignedTo?->name,
            'watchers'    => $l->watchers_count,
            'files'       => $l->attachments_count,
            'confidential'=> (bool) $l->confidential,
            'score'       => $l->urgency_score,
            'notify'      => $l->notification_method,
            'url'         => route('admin.letters.show', $l),
            'statusUrl'   => route('admin.letters.status', $l),
        ])->values();

        // Intake: letters received per day for the last 14 days
        $from   = now()->startOfDay()->subDays(13);
        $byDay  = $letters->filter(fn ($l) => $l->received_date && $l->received_date->gte($from))
                          ->countBy(fn ($l) => $l->received_date->toDateString());
        $intake = collect(range(0, 13))->map(function ($i) use ($from, $byDay) {
            $d = $from->copy()->addDays($i);
            return ['date' => $d->toDateString(), 'label' => $d->format('D j M'), 'count' => (int) ($byDay[$d->toDateString()] ?? 0)];
        })->values();

        // Average time to first response over the last 90 days (hours)
        $responded   = $letters->filter(fn ($l) => $l->responded_at && $l->created_at && $l->responded_at->gte(now()->subDays(90)));
        $avgResponse = $responded->isNotEmpty()
            ? round($responded->avg(fn ($l) => max(0, $l->created_at->diffInMinutes($l->responded_at)) / 60), 1)
            : null;

        $users = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        /** @var \App\Models\User $me */
        $me = Auth::user();
        $fullStatusRights = $me->hasAnyRole(['school_admin', 'headmaster']);

        return view('admin.letters.index', compact(
            'lettersJson', 'intake', 'avgResponse', 'users', 'categories', 'fullStatusRights'
        ));
    }

    // ── KANBAN DATA ──────────────────────────────────────────────────────────
    public function kanban(Request $request)
    {
        $this->authorize('view_letters');

        $base = Letter::with(['assignedTo'])
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->when($request->assigned_to, fn($q) => $q->where('assigned_to', $request->assigned_to));

        $columns = [];
        foreach (['received', 'under_review', 'responded', 'approved', 'rejected', 'archived'] as $status) {
            $columns[$status] = (clone $base)->where('status', $status)->latest()->limit(50)->get();
        }

        return view('admin.letters.kanban', compact('columns'));
    }

    // ── CREATE / STORE ───────────────────────────────────────────────────────
    public function create()
    {
        $this->authorize('manage_letters');
        $students  = \App\Models\Student::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name']);
        $staff     = \App\Models\Staff::where('status', 'active')->orderBy('full_name')->get(['id', 'full_name']);
        $users     = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $templates = \App\Models\LetterTemplate::where('is_active', true)->orderBy('name')->get(['id', 'name', 'letter_category', 'letter_type']);

        // Recent (non-confidential) senders, so repeat correspondents autofill in one click
        $recentSenders = Letter::where('confidential', false)
            ->latest()->limit(400)
            ->get(['sender_name', 'sender_type', 'sender_phone', 'sender_email', 'sender_address', 'related_student_id', 'related_staff_id', 'received_date'])
            ->unique(fn ($l) => mb_strtolower(trim($l->sender_name)))
            ->take(150)
            ->map(fn ($l) => [
                'name'    => $l->sender_name,
                'type'    => $l->sender_type,
                'phone'   => $l->sender_phone,
                'email'   => $l->sender_email,
                'address' => $l->sender_address,
                'student' => $l->related_student_id,
                'staff'   => $l->related_staff_id,
                'last'    => $l->received_date?->format('j M Y'),
            ])->values();

        // Expected next reference (the real one is allocated under a lock on save)
        $letterSettings = \App\Services\LetterSettings::for();
        $lastRef = Letter::where('reference_number', 'like', $letterSettings->refPattern())->orderByDesc('id')->value('reference_number');
        $nextRef = $letterSettings->nextRef($lastRef);

        return view('admin.letters.create', compact('students', 'staff', 'users', 'templates', 'recentSenders', 'nextRef'));
    }

    public function store(StoreLetterRequest $request)
    {
        $this->authorize('manage_letters');

        $letter = DB::transaction(function () use ($request) {
            /** @var \App\Models\User $user */
            $user     = Auth::user();
            $schoolId = $user->school_id;
            $data     = $request->validated();

            // Auto-routing (may override assigned_to, priority, category)
            $data = $this->routing->apply($data, $schoolId);
            if (empty($data['assigned_to']) && ($fallback = \App\Services\LetterSettings::for()->defaultAssignee())
                && \App\Models\User::whereKey($fallback)->where('is_active', true)->exists()) {
                $data['assigned_to'] = $fallback;
            }

            // "Auto-detect" posts an empty category: classify it, falling back to 'other'
            // (the column is NOT NULL, so an empty value must never reach the insert).
            if (empty($data['letter_category'])) {
                $data['letter_category'] = $this->classifier->classify($data['subject'] ?? '', $data['description'] ?? '')['category'] ?? 'other';
            }

            // SLA deadline
            $data['sla_deadline'] = $this->sla->calculateDeadline(
                $data['priority'],
                \Carbon\Carbon::parse($data['received_date'])
            );

            $data['reference_number'] = $this->generateRefNumber($schoolId);
            $data['received_by']      = Auth::id();

            // Duplicate flag
            if (!empty($data['duplicate_of_id'])) {
                // user explicitly flagged it
            } else {
                $dup = $this->classifier->detectDuplicate($data, $schoolId);
                if ($dup) $data['duplicate_of_id'] = $dup->id;
            }

            $letter = Letter::create($data);

            // Attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("letters/{$schoolId}/{$letter->id}", 'private');
                    $att  = $letter->attachments()->create([
                        'school_id'   => $schoolId,
                        'file_path'   => $path,
                        'file_name'   => $file->getClientOriginalName(),
                        'file_type'   => $file->getMimeType(),
                        'uploaded_by' => Auth::id(),
                    ]);
                    $this->activity->logAttachment($letter, $att->file_name);
                }
            }

            $this->activity->log($letter, 'created');
            $this->audit->log('letter.created', $letter);

            // Acknowledge receipt to the sender (SMS/email per notification_method), once saved.
            if ($letter->letter_type === 'incoming' && $letter->notification_method !== 'none'
                && \App\Services\LetterSettings::for()->receiptEnabled()) {
                \App\Jobs\SendLetterReceivedNotificationJob::dispatch($letter->id)
                    ->onQueue('notifications')->afterCommit();
            }

            return $letter;
        });

        $msg = "Letter {$letter->reference_number} logged successfully.";
        return match ($request->input('after')) {
            'another' => redirect()->route('admin.letters.create')->with('success', $msg),
            'view'    => redirect()->route('admin.letters.show', $letter)->with('success', $msg),
            default   => redirect()->route('admin.letters.index')->with('success', $msg),
        };
    }

    // ── SHOW ────────────────────────────────────────────────────────────────
    public function show(Letter $letter)
    {
        $this->authorize('view', $letter);
        $letter->load([
            'receivedBy', 'assignedTo', 'respondedBy',
            'attachments', 'relatedStudent', 'relatedStaff',
            'comments.user', 'logs.user', 'responseHistory.user',
            'watchers.user', 'duplicateOf',
        ]);

        $templates = \App\Models\LetterTemplate::where('is_active', true)
            ->where(fn($q) => $q->whereNull('letter_category')->orWhere('letter_category', $letter->letter_category))
            ->orderBy('name')->get();

        $users = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $this->activity->log($letter, 'viewed');

        /** @var \App\Models\User $me */
        $me = Auth::user();
        $fullStatusRights = $me->hasAnyRole(['school_admin', 'headmaster']);

        return view('admin.letters.show', compact('letter', 'templates', 'users', 'fullStatusRights'));
    }

    // ── EDIT / UPDATE ────────────────────────────────────────────────────────
    public function edit(Letter $letter)
    {
        $this->authorize('manage_letters');
        $students = \App\Models\Student::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name']);
        $staff    = \App\Models\Staff::where('status', 'active')->orderBy('full_name')->get(['id', 'full_name']);
        $users    = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $letter->load('attachments');
        $allowedStatuses = $this->allowedStatuses();
        return view('admin.letters.edit', compact('letter', 'students', 'staff', 'users', 'allowedStatuses'));
    }

    public function update(UpdateLetterRequest $request, Letter $letter)
    {
        $this->authorize('manage_letters');
        $oldStatus = $letter->status;
        $data      = collect($request->validated())->except(['attachments', 'recalc_sla'])->all();

        // Same role rule as the quick status update: only the head/school admin may decide.
        if (isset($data['status']) && $data['status'] !== $oldStatus && !in_array($data['status'], $this->allowedStatuses(), true)) {
            return back()->withInput()->withErrors(['status' => 'Only the head or school admin can set this status.']);
        }

        // Snapshot response if changed
        if ($request->filled('response_note') && $request->response_note !== $letter->response_note) {
            LetterResponseHistory::create([
                'school_id'     => $letter->school_id,
                'letter_id'     => $letter->id,
                'user_id'       => Auth::id(),
                'response_note' => $request->response_note,
                'status'        => $request->status ?? $letter->status,
            ]);
        }

        // Priority or date changed → move the reply deadline (unless the user opted out)
        $priority = $data['priority'] ?? $letter->priority;
        $received = isset($data['received_date']) ? \Carbon\Carbon::parse($data['received_date']) : $letter->received_date;
        if ($request->boolean('recalc_sla', true)
            && ($priority !== $letter->priority || ($received && !$received->isSameDay($letter->received_date)))) {
            $data['sla_deadline'] = $this->sla->calculateDeadline($priority, $received->copy()->startOfDay());
            $data['sla_breached'] = $data['sla_deadline']->isPast();
        }

        // A decision made from the edit page is still a response
        if (isset($data['status']) && $data['status'] !== $oldStatus
            && in_array($data['status'], ['responded', 'approved', 'rejected'], true)) {
            $data['responded_by'] = Auth::id();
            $data['responded_at'] = now();
        }

        $letter->update($data);

        if ($request->hasFile('attachments')) {
            $room = max(0, 10 - $letter->attachments()->count());
            foreach (array_slice($request->file('attachments'), 0, $room) as $file) {
                $path = $file->store("letters/{$letter->school_id}/{$letter->id}", 'private');
                $att  = $letter->attachments()->create([
                    'school_id'   => $letter->school_id,
                    'file_path'   => $path,
                    'file_name'   => $file->getClientOriginalName(),
                    'file_type'   => $file->getMimeType(),
                    'uploaded_by' => Auth::id(),
                ]);
                $this->activity->logAttachment($letter, $att->file_name);
            }
        }

        if ($letter->wasChanged('status')) {
            $this->activity->logStatusChange($letter, $oldStatus, $letter->status);
            event(new LetterStatusChanged($letter, $oldStatus));
        }

        return redirect()->route('admin.letters.show', $letter)->with('success', 'Letter updated.');
    }

    /** Statuses the current user may move a letter to. */
    private function allowedStatuses(): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $user->hasAnyRole(['school_admin', 'headmaster'])
            ? ['received', 'under_review', 'responded', 'approved', 'rejected', 'archived']
            : ['received', 'under_review', 'archived'];
    }

    // ── QUICK STATUS UPDATE ──────────────────────────────────────────────────
    public function updateStatus(Request $request, Letter $letter)
    {
        $allowed = $this->allowedStatuses();

        $request->validate([
            'status'        => 'required|in:' . implode(',', $allowed),
            'response_note' => 'nullable|string|max:2000',
        ]);

        $oldStatus = $letter->status;

        // Snapshot response note if provided
        if ($request->filled('response_note')) {
            LetterResponseHistory::create([
                'school_id'     => $letter->school_id,
                'letter_id'     => $letter->id,
                'user_id'       => Auth::id(),
                'response_note' => $request->response_note,
                'status'        => $request->status,
            ]);
        }

        $letter->update([
            'status'        => $request->status,
            'response_note' => $request->response_note ?? $letter->response_note,
            'responded_by'  => Auth::id(),
            'responded_at'  => now(),
        ]);

        $this->activity->logStatusChange($letter, $oldStatus, $request->status);
        event(new LetterStatusChanged($letter, $oldStatus));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'status' => $request->status]);
        }
        return back()->with('success', 'Status updated.');
    }

    // ── BULK ACTIONS ─────────────────────────────────────────────────────────
    public function bulk(Request $request)
    {
        $this->authorize('manage_letters');
        $request->validate([
            'action'     => 'required|in:assign,close,archive,mark_urgent',
            'letter_ids' => 'required|array|min:1|max:100',
            'letter_ids.*' => 'integer|exists:letters,id',
            'assigned_to'  => 'nullable|exists:users,id',
        ]);

        $letters = Letter::whereIn('id', $request->letter_ids)->get();

        foreach ($letters as $letter) {
            match ($request->action) {
                'assign'      => $letter->update(['assigned_to' => $request->assigned_to]),
                'close'       => $letter->update(['status' => 'archived']),
                'archive'     => $letter->update(['status' => 'archived']),
                'mark_urgent' => $letter->update(['priority' => 'urgent']),
            };
            $this->activity->log($letter, 'bulk_' . $request->action);
        }

        return back()->with('success', count($letters) . ' letters updated.');
    }

    // ── WATCHERS ─────────────────────────────────────────────────────────────
    public function addWatcher(Request $request, Letter $letter)
    {
        $this->authorize('manage_letters');
        $request->validate(['user_id' => 'required|exists:users,id']);

        LetterWatcher::firstOrCreate([
            'school_id' => $letter->school_id,
            'letter_id' => $letter->id,
            'user_id'   => $request->user_id,
        ]);

        $this->activity->log($letter, 'watcher_added', ['user_id' => $request->user_id]);

        return back()->with('success', 'Watcher added.');
    }

    public function removeWatcher(Letter $letter, \App\Models\LetterWatcher $watcher)
    {
        $this->authorize('manage_letters');
        $watcher->delete();
        return back()->with('success', 'Watcher removed.');
    }

    // ── GENERATE REPLY PDF ───────────────────────────────────────────────────
    public function generateReplyPdf(Letter $letter)
    {
        $this->authorize('manage_letters');

        if (!$letter->body_html && !$letter->response_note) {
            return back()->with('error', 'Write a response before generating a PDF.');
        }

        $path = $this->pdf->generate($letter);
        $this->activity->logReplyGenerated($letter);
        $this->audit->log('letter.reply_pdf_generated', $letter);

        return redirect($this->pdf->getTemporaryUrl($letter));
    }

    public function downloadReplyPdf(Letter $letter)
    {
        $this->authorize('view', $letter);
        if (!$letter->reply_pdf_path) return back()->with('error', 'No reply PDF exists yet.');
        return Storage::disk('private')->download(
            $letter->reply_pdf_path,
            "Reply-{$letter->reference_number}.pdf"
        );
    }

    // ── ATTACHMENT SERVE ─────────────────────────────────────────────────────
    public function serveAttachment(\App\Models\LetterAttachment $attachment)
    {
        $this->authorize('view_letters');
        $disk = Storage::disk('private');
        abort_unless($disk->exists($attachment->file_path), 404, 'This attachment file is missing.');
        $this->audit->log('letter_attachment.viewed', $attachment);

        // Local disks cannot sign temporary URLs: stream the file (opens inline in the browser).
        return $disk->response($attachment->file_path, $attachment->file_name ?: basename($attachment->file_path));
    }

    // ── CLASSIFY (AJAX) ──────────────────────────────────────────────────────
    public function classify(Request $request)
    {
        $request->validate(['subject' => 'required|string', 'description' => 'nullable|string']);
        $result = $this->classifier->classify($request->subject, $request->description ?? '');
        return response()->json($result);
    }

    // ── SENDER MATCH (AJAX) ──────────────────────────────────────────────────
    public function matchSender(Request $request)
    {
        $request->validate(['name' => 'required|string|min:2']);
        /** @var \App\Models\User $user */
        $user   = Auth::user();
        $result = $this->classifier->matchSender($request->name, $user->school_id);
        return response()->json($result);
    }

    // ── DUPLICATE CHECK (AJAX) ──────────────────────────────────────────────
    public function checkDuplicate(Request $request)
    {
        /** @var \App\Models\User $user */
        $user   = Auth::user();
        $dup    = $this->classifier->detectDuplicate($request->only(['sender_email', 'sender_phone']), $user->school_id);
        if ($dup) {
            return response()->json([
                'reference_number' => $dup->reference_number,
                'id'               => $dup->id,
                'subject'          => $dup->confidential ? 'Confidential letter' : $dup->subject,
                'received'         => $dup->received_date?->format('j M Y'),
                'status'           => str_replace('_', ' ', $dup->status),
                'url'              => route('admin.letters.show', $dup),
            ]);
        }
        return response()->json([]);
    }

    // ── PRIVATE ─────────────────────────────────────────────────────────────
    private function generateRefNumber(int $schoolId): string
    {
        $settings = \App\Services\LetterSettings::for(\App\Models\School::find($schoolId));
        $last = Letter::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('reference_number', 'like', $settings->refPattern())
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference_number');
        $ref = $settings->nextRef($last);
        // Never collide with an existing number (e.g. after the format was changed back and forth)
        while (Letter::withoutSchoolScope()->where('school_id', $schoolId)->where('reference_number', $ref)->exists()) {
            $ref = $settings->nextRef($ref);
        }
        return $ref;
    }
}
