<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAdmissionNotificationJob;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Student;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('view_documents');

        $documents = Document::with(['student', 'documentType', 'reviewedBy'])
            ->when($request->status,            fn($q) => $q->where('status', $request->status))
            ->when($request->search,            fn($q) => $q->whereHas('student',
                fn($s) => $s->where('full_name', 'like', "%{$request->search}%")
                           ->orWhere('index_number', 'like', "%{$request->search}%")
            ))
            ->when($request->document_type_id,  fn($q) => $q->where('document_type_id', $request->document_type_id))
            ->when($request->uploaded_from,     fn($q) => $q->whereDate('created_at', '>=', $request->uploaded_from))
            ->when($request->uploaded_to,       fn($q) => $q->whereDate('created_at', '<=', $request->uploaded_to))
            ->when($request->reupload === '1',  fn($q) => $q->where('upload_count', '>', 1))
            ->latest()
            ->paginate((int) $request->get('per_page', 25))->withQueryString();

        $docTypes = DocumentType::where('is_active', true)->orderBy('name')->get();

        $counts = Document::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')->pluck('count', 'status');

        return view('admin.documents.index', compact('documents', 'docTypes', 'counts'));
    }

    public function show(Document $document)
    {
        $this->authorize('view_documents');
        $document->load(['student', 'documentType', 'reviewedBy']);
        return view('admin.documents.show', compact('document'));
    }

    public function approve(Request $request, Document $document)
    {
        $this->authorize('manage_documents');

        $document->update([
            'status'         => 'approved',
            'reviewed_by'    => auth()->id(),
            'reviewed_at'    => now(),
            'rejection_note' => null,
        ]);

        $this->audit->log('document.approved', $document);
        \App\Models\AdmissionLog::record($document->student, 'document_approved',
            ($document->documentType?->name ?? 'Document') . ' approved by admin.', auth()->id());

        // Auto-admit: form completed + all mandatory docs approved = admitted
        $student = $document->student;
        if ($student && in_array($student->admission_status, ['form_completed','documents_uploaded'])) {
            $required = \App\Models\DocumentType::where('school_id', $student->school_id)
                ->where('is_mandatory', true)->count();
            $approved = \App\Models\Document::where('student_id', $student->id)
                ->where('status', 'approved')->count();
            if ($required > 0 && $approved >= $required) {
                $student->update([
                    'admission_status' => 'admitted',
                    'admitted_at'      => now(),
                ]);
                // Notify parent: all docs approved → admitted
                try {
                    $student->load(['guardians','school']);
                    SendAdmissionNotificationJob::dispatch($student, 'approved');
                } catch (\Throwable $e) {
                    \Log::warning('Docs approved notification failed: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', "Document approved for {$document->student?->full_name}.");
    }

    public function reject(Request $request, Document $document)
    {
        $this->authorize('manage_documents');

        $request->validate(['rejection_note' => 'required|string|min:5|max:500']);

        $document->update([
            'status'         => 'rejected',
            'reviewed_by'    => auth()->id(),
            'reviewed_at'    => now(),
            'rejection_note' => $request->rejection_note,
            'can_reupload'   => true,
        ]);

        $this->audit->log('document.rejected', $document);
        \App\Models\AdmissionLog::record($document->student, 'document_rejected',
            ($document->documentType?->name ?? 'Document') . ' rejected. Reason: ' . ($document->rejection_note ?? 'None'), auth()->id());

        // Notify parent about rejection
        try {
            $student = $document->student;
            if ($student) {
                $student->load(['guardians','school']);
                $rejectedDocs = \App\Models\Document::where('student_id', $student->id)
                    ->where('status', 'rejected')
                    ->with('documentType')
                    ->get()
                    ->map(fn($d) => [
                        'name'   => $d->documentType?->name ?? 'Document',
                        'reason' => $d->rejection_note,
                    ])->toArray();
                SendAdmissionNotificationJob::dispatch($student, 'rejected', ['rejectedDocs' => $rejectedDocs]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Doc rejected notification failed: ' . $e->getMessage());
        }

        return back()->with('success', "Document rejected. Parent and student have been notified.");
    }

    public function bulkApprove(Request $request)
    {
        $this->authorize('manage_documents');

        $request->validate(['document_ids' => 'required|array', 'document_ids.*' => 'exists:documents,id']);

        // Skip already-rejected documents — only approve pending ones
        Document::whereIn('id', $request->document_ids)
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('status', ['pending', 'uploaded'])  // never touch rejected
            ->update([
                'status'      => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

        $count = count($request->document_ids);
        $this->audit->log('documents.bulk_approved', null, null, ['count' => $count]);

        // Auto-admit and notify students whose all mandatory docs are now approved
        $studentIds = \App\Models\Document::whereIn('id', $request->document_ids)->pluck('student_id')->unique();
        foreach ($studentIds as $sid) {
            $stu = \App\Models\Student::find($sid);
            if (!$stu || !in_array($stu->admission_status, ['form_completed','documents_uploaded'])) continue;
            $required      = \App\Models\DocumentType::where('school_id', $stu->school_id)->where('is_mandatory', true)->count();
            $approvedCount = \App\Models\Document::where('student_id', $sid)->where('status', 'approved')->count();
            if ($required > 0 && $approvedCount >= $required) {
                $stu->update(['admission_status' => 'admitted', 'admitted_at' => now()]);
                \App\Models\AdmissionLog::record($stu, 'admitted', 'All documents approved. Student admitted.', auth()->id());
                try {
                    $stu->load(['guardians','school']);
                    SendAdmissionNotificationJob::dispatch($stu, 'approved');
                } catch (\Throwable $e) {
                    \Log::warning('Bulk approve notification failed: ' . $e->getMessage());
                }
            }
        }

        return back()->with('success', "{$count} document(s) approved.");
    }

    public function bulkReject(Request $request)
    {
        $this->authorize('manage_documents');
        $request->validate([
            'document_ids'   => 'required|array',
            'document_ids.*' => 'exists:documents,id',
            'rejection_note' => 'required|string|min:5|max:500',
        ]);

        Document::whereIn('id', $request->document_ids)
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('status', ['pending', 'uploaded'])
            ->update([
                'status'         => 'rejected',
                'reviewed_by'    => auth()->id(),
                'reviewed_at'    => now(),
                'rejection_note' => $request->rejection_note,
                'can_reupload'   => true,
            ]);

        $count = count($request->document_ids);
        $this->audit->log('documents.bulk_rejected', null, null, ['count' => $count]);

        // Notify affected students
        $studentIds = Document::whereIn('id', $request->document_ids)->pluck('student_id')->unique();
        foreach ($studentIds as $sid) {
            try {
                $stu = \App\Models\Student::find($sid);
                if (!$stu) continue;
                $stu->load(['guardians', 'school']);
                $rejectedDocs = Document::where('student_id', $sid)
                    ->where('status', 'rejected')->with('documentType')->get()
                    ->map(fn($d) => ['name' => $d->documentType?->name ?? 'Document', 'reason' => $d->rejection_note])
                    ->toArray();
                SendAdmissionNotificationJob::dispatch($stu, 'rejected', ['rejectedDocs' => $rejectedDocs]);
            } catch (\Throwable $e) {
                \Log::warning('Bulk reject notification failed: ' . $e->getMessage());
            }
        }

        return back()->with('success', "{$count} document(s) rejected.");
    }

    public function serve(Document $document)
    {
        $this->authorize('view_documents');

        if (!$document->file_path || !Storage::disk('private')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        try { $this->audit->log('document.viewed', $document); } catch (\Throwable) {}

        $disk     = Storage::disk('private');
        $filename = $document->original_filename ?? basename($document->file_path);
        $mime     = $document->mime_type ?? $disk->mimeType($document->file_path) ?? 'application/octet-stream';

        $safeFilename = rawurlencode(str_replace(['"', '\\'], '', $filename));

        return response()->stream(function () use ($disk, $document) {
            $stream = $disk->readStream($document->file_path);
            fpassthru($stream);
            if (is_resource($stream)) fclose($stream);
        }, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => "inline; filename=\"{$safeFilename}\"; filename*=UTF-8''{$safeFilename}",
            'Cache-Control'       => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function studentDocuments(Student $student)
    {
        $this->authorize('view_documents');

        $documents = Document::where('student_id', $student->id)
            ->with(['documentType', 'reviewedBy'])
            ->latest()->get();

        $docTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->orderBy('name')->get();

        return view('admin.documents.student', compact('student', 'documents', 'docTypes'));
    }
}
