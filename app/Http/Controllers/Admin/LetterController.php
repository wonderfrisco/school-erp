<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLetterRequest;
use App\Http\Requests\Admin\UpdateLetterRequest;
use App\Events\LetterStatusChanged;
use App\Models\Letter;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LetterController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index(Request $request) {
        $this->authorize('view_letters');
        $query = Letter::with(['receivedBy','assignedTo','relatedStudent'])
            ->when($request->status, fn($q) => $q->where('status',$request->status))
            ->when($request->letter_type, fn($q) => $q->where('letter_type',$request->letter_type))
            ->when($request->priority, fn($q) => $q->where('priority',$request->priority))
            ->when($request->sender_type, fn($q) => $q->where('sender_type',$request->sender_type))
            ->when($request->search, fn($q) => $q->where('reference_number','like',"%{$request->search}%")
                ->orWhere('subject','like',"%{$request->search}%")
                ->orWhere('sender_name','like',"%{$request->search}%"))
            ->latest();

        $letters = $query->paginate(config('school-erp.pagination', 20))->withQueryString();
        $statusColors   = ['received'=>'blue','under_review'=>'amber','responded'=>'green','closed'=>'gray','escalated'=>'red'];
        $priorityColors = ['low'=>'gray','normal'=>'blue','high'=>'amber','urgent'=>'red'];
        return view('admin.letters.index', compact('letters','statusColors','priorityColors'));
    }

    public function create() {
        $this->authorize('manage_letters');
        $students = \App\Models\Student::where('is_active',true)->orderBy('full_name')->get();
        $staff = \App\Models\Staff::where('status','active')->orderBy('full_name')->get();
        $users = \App\Models\User::where('is_active',true)->orderBy('name')->get();
        return view('admin.letters.create', compact('students','staff','users'));
    }

    public function store(StoreLetterRequest $request) {
        $this->authorize('manage_letters');

        DB::transaction(function() use ($request) {
            $schoolId = auth()->user()->school_id;
            $refNumber = $this->generateRefNumber($schoolId);

            $letter = Letter::create(array_merge($request->validated(), [
                'reference_number' => $refNumber,
                'received_by'      => auth()->id(),
            ]));

            // Handle file attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("letters/{$schoolId}/{$letter->id}", 'private');
                    $letter->attachments()->create([
                        'school_id'   => $schoolId,
                        'file_path'   => $path,
                        'file_name'   => $file->getClientOriginalName(),
                        'file_type'   => $file->getMimeType(),
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            $this->audit->log('letter.created', $letter);
        });

        return redirect()->route('admin.letters.index')->with('success','Letter logged successfully.');
    }

    public function show(Letter $letter) {
        $this->authorize('view', $letter);
        $letter->load(['receivedBy','assignedTo','respondedBy','attachments','relatedStudent','relatedStaff']);
        return view('admin.letters.show', compact('letter'));
    }

    public function edit(Letter $letter) {
        $this->authorize('manage_letters');
        $students = \App\Models\Student::where('is_active',true)->orderBy('full_name')->get();
        $staff = \App\Models\Staff::where('status','active')->orderBy('full_name')->get();
        $users = \App\Models\User::where('is_active',true)->orderBy('name')->get();
        return view('admin.letters.edit', compact('letter','students','staff','users'));
    }

    public function update(UpdateLetterRequest $request, Letter $letter) {
        $this->authorize('manage_letters');
        $oldStatus = $letter->status;
        $letter->update($request->validated());

        if ($letter->wasChanged('status')) {
            event(new LetterStatusChanged($letter, $oldStatus));
        }

        return redirect()->route('admin.letters.show', $letter)->with('success','Letter updated.');
    }

    public function updateStatus(Request $request, Letter $letter) {
        $allowed = auth()->user()->hasAnyRole(['school_admin','headmaster'])
            ? ['received','under_review','responded','approved','rejected','archived']
            : ['received','under_review','archived'];

        $request->validate(['status' => 'required|in:'.implode(',',$allowed)]);
        $oldStatus = $letter->status;
        $letter->update([
            'status'         => $request->status,
            'response_note'  => $request->response_note,
            'responded_by'   => auth()->id(),
            'responded_at'   => now(),
        ]);

        event(new LetterStatusChanged($letter, $oldStatus));
        return back()->with('success','Letter status updated.');
    }

    public function serveAttachment(\App\Models\LetterAttachment $attachment) {
        $this->authorize('view_letters');
        $ttl = config('filesystems.signed_url_ttl', 30);
        $this->audit->log('letter_attachment.viewed', $attachment);
        return redirect(Storage::temporaryUrl($attachment->file_path, now()->addMinutes($ttl)));
    }

    private function generateRefNumber(int $schoolId): string {
        $year = now()->year;
        $last = Letter::withoutSchoolScope()
            ->where('school_id',$schoolId)
            ->where('reference_number','like',"LTR-{$year}-%")
            ->orderByDesc('id')->value('reference_number');
        $seq = 1;
        if ($last) { $parts = explode('-',$last); $seq = (int)end($parts)+1; }
        return sprintf('LTR-%d-%05d', $year, $seq);
    }
}

