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

        $letters = Letter::with(['assignedTo', 'watchers'])
            ->latest()
            ->get();

        // Global stats (unfiltered — always reflects totals for the whole school)
        $stats = Letter::selectRaw('
            COUNT(*) as total,
            SUM(status IN ("received","under_review")) as open,
            SUM(sla_breached = 1 AND status NOT IN ("responded","approved","rejected","archived")) as overdue,
            SUM(priority = "urgent" AND status IN ("received","under_review")) as urgent
        ')->first();

        // Per-status counts for tab badges (unfiltered)
        $statusCounts = Letter::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Count of SLA-breached open letters
        $overdueCount = Letter::where('sla_breached', true)
            ->whereNotIn('status', ['responded', 'approved', 'rejected', 'archived'])
            ->count();

        $users = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.letters.index', compact('letters', 'stats', 'statusCounts', 'overdueCount', 'users'));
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
        return view('admin.letters.create', compact('students', 'staff', 'users', 'templates'));
    }

    public function store(StoreLetterRequest $request)
    {
        $this->authorize('manage_letters');

        DB::transaction(function () use ($request) {
            /** @var \App\Models\User $user */
            $user     = Auth::user();
            $schoolId = $user->school_id;
            $data     = $request->validated();

            // Auto-routing (may override assigned_to, priority, category)
            $data = $this->routing->apply($data, $schoolId);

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
            if ($letter->letter_type === 'incoming' && $letter->notification_method !== 'none') {
                \App\Jobs\SendLetterReceivedNotificationJob::dispatch($letter->id)
                    ->onQueue('notifications')->afterCommit();
            }
        });

        return redirect()->route('admin.letters.index')->with('success', 'Letter logged successfully.');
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

        return view('admin.letters.show', compact('letter', 'templates', 'users'));
    }

    // ── EDIT / UPDATE ────────────────────────────────────────────────────────
    public function edit(Letter $letter)
    {
        $this->authorize('manage_letters');
        $students = \App\Models\Student::where('is_active', true)->orderBy('full_name')->get(['id', 'full_name']);
        $staff    = \App\Models\Staff::where('status', 'active')->orderBy('full_name')->get(['id', 'full_name']);
        $users    = \App\Models\User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        return view('admin.letters.edit', compact('letter', 'students', 'staff', 'users'));
    }

    public function update(UpdateLetterRequest $request, Letter $letter)
    {
        $this->authorize('manage_letters');
        $oldStatus = $letter->status;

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

        $letter->update($request->validated());

        if ($letter->wasChanged('status')) {
            $this->activity->logStatusChange($letter, $oldStatus, $letter->status);
            event(new LetterStatusChanged($letter, $oldStatus));
        }

        return redirect()->route('admin.letters.show', $letter)->with('success', 'Letter updated.');
    }

    // ── QUICK STATUS UPDATE ──────────────────────────────────────────────────
    public function updateStatus(Request $request, Letter $letter)
    {
        /** @var \App\Models\User $user */
        $user    = Auth::user();
        $allowed = $user->hasAnyRole(['school_admin', 'headmaster'])
            ? ['received', 'under_review', 'responded', 'approved', 'rejected', 'archived']
            : ['received', 'under_review', 'archived'];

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
            return response()->json(['reference_number' => $dup->reference_number, 'id' => $dup->id]);
        }
        return response()->json([]);
    }

    // ── PRIVATE ─────────────────────────────────────────────────────────────
    private function generateRefNumber(int $schoolId): string
    {
        $year = now()->year;
        $last = Letter::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('reference_number', 'like', "LTR-{$year}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference_number');
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq   = (int) end($parts) + 1;
        }
        return sprintf('LTR-%d-%05d', $year, $seq);
    }
}
