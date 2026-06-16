<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\Student;
use App\Models\Transcript;
use App\Services\AuditService;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, Storage};
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function __construct(
        private CertificateService $service,
        private AuditService $audit,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('generate_certificates');

        // â"€â"€ Stats cached for 5 min —" avoids 4 COUNT queries on every page load â"€â"€
        $schoolId = current_school()?->id;
        $stats = Cache::remember("cert_stats_{$schoolId}", config('school-erp.cache.cert_stats', 300), fn() => [
            'certs'      => Certificate::count(),
            'trans'      => Transcript::count(),
            'pending'    => Certificate::where('status', 'pending')->count()
                          + Transcript::where('status', 'pending')->count(),
            'downloaded' => Certificate::where('status', 'downloaded')->count()
                          + Transcript::where('status', 'downloaded')->count(),
        ]);

        $showRevoked = $request->boolean('show_revoked');

        // â"€â"€ Only load columns we actually display —" drop approvedBy entirely â"€â"€
        $certQuery = Certificate::with([
                'student:id,full_name,index_number',
                'requestedBy:id,name',
            ])
            ->when($showRevoked, fn($q) => $q->withTrashed())
            ->when($request->status && !$showRevoked, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->whereHas('student',
                fn($s) => $s->where('full_name', 'like', "%{$request->search}%")
                          ->orWhere('index_number', 'like', "%{$request->search}%")
            ));

        $transQuery = Transcript::with([
                'student:id,full_name,index_number',
                'requestedBy:id,name',
            ])
            ->when($showRevoked, fn($q) => $q->withTrashed())
            ->when($request->status && !$showRevoked, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->whereHas('student',
                fn($s) => $s->where('full_name', 'like', "%{$request->search}%")
                          ->orWhere('index_number', 'like', "%{$request->search}%")
            ));

        $certificates = $certQuery->orderByDesc('created_at')->paginate(config('school-erp.pagination', 20))->withQueryString();
        $transcripts  = $transQuery->orderByDesc('created_at')->paginate(config('school-erp.pagination', 20))->withQueryString();

        // Revoked counts for the toggle badge
        $revokedCertCount  = Certificate::onlyTrashed()->count();
        $revokedTransCount = Transcript::onlyTrashed()->count();

        $years = AcademicYear::orderByDesc('id')->get();

        // Student list intentionally NOT passed —" replaced with AJAX search
        // $showRevoked and revoked counts passed for the toggle UI
        return view('admin.certificates.index', compact(
            'certificates', 'transcripts', 'years', 'stats',
            'showRevoked', 'revokedCertCount', 'revokedTransCount'
        ));
    }

    /**
     * AJAX student search —" called by the generate modal typeahead.
     * Returns max 15 matching students as JSON, never loads all students.
     */
    public function searchStudents(Request $request)
    {
        $this->authorize('generate_certificates');

        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) return response()->json([]);

        $students = Student::where('is_active', true)
            ->where(fn($query) => $query
                ->where('full_name', 'like', "%{$q}%")
                ->orWhere('index_number', 'like', "%{$q}%")
            )
            ->select('id', 'full_name', 'index_number')
            ->orderBy('full_name')
            ->limit(config('school-erp.search.student_limit', 15))
            ->get();

        return response()->json($students);
    }

    public function generate(Request $request, Student $student)
    {
        $this->authorize('generate_certificates');

        $data = $request->validate([
            'type'             => 'required|in:certificate,transcript',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        if ($data['type'] === 'certificate') {
            $cert = Certificate::create([
                'school_id'        => $student->school_id,
                'student_id'       => $student->id,
                'academic_year_id' => $data['academic_year_id'],
                'unique_token'     => Str::uuid(),
                'status'           => 'approved',
                'requested_by'     => auth()->id(),
                'approved_by'      => auth()->id(),
                'requested_at'     => now(),
                'approved_at'      => now(),
            ]);
            $this->service->generateCertificate($cert);
        } else {
            $transcript = Transcript::create([
                'school_id'        => $student->school_id,
                'student_id'       => $student->id,
                'academic_year_id' => $data['academic_year_id'],
                'unique_token'     => Str::uuid(),
                'status'           => 'approved',
                'requested_by'     => auth()->id(),
                'approved_by'      => auth()->id(),
                'requested_at'     => now(),
                'approved_at'      => now(),
            ]);
            $this->service->generateTranscript($transcript);
        }

        // Bust the stats cache so counts update immediately
        Cache::forget('cert_stats_' . current_school()?->id);

        return back()->with('success', "Document generated for {$student->full_name}.");
    }

    public function approve(Request $request, int|string $requestId)
    {
        $this->authorize('approve_transcript_requests');

        $cert = Certificate::find($requestId) ?? Transcript::findOrFail($requestId);
        $cert->update([
            'status'        => 'approved',
            'approved_by'   => auth()->id(),
            'approved_at'   => now(),
            'approval_note' => $request->approval_note,
        ]);

        if ($cert instanceof Certificate) {
            $this->service->generateCertificate($cert);
        } else {
            $this->service->generateTranscript($cert);
        }

        Cache::forget('cert_stats_' . current_school()?->id);
        return back()->with('success', 'Request approved and document generated.');
    }

    public function regenerate(Request $request, int|string $id)
    {
        $this->authorize('generate_certificates');

        $doc = Certificate::find($id) ?? Transcript::findOrFail($id);

        $this->audit->log('certificate.regenerated', $doc);

        if ($doc instanceof Certificate) {
            $this->service->generateCertificate($doc);
        } else {
            $this->service->generateTranscript($doc);
        }

        Cache::forget('cert_stats_' . current_school()?->id);

        $type = $doc instanceof Certificate ? 'Certificate' : 'Transcript';
        return back()->with('success', "{$type} regenerated for {$doc->student->full_name}.");
    }

    public function destroy(Request $request, int|string $id)
    {
        $this->authorize('generate_certificates');

        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $doc = Certificate::find($id) ?? Transcript::findOrFail($id);

        // Delete the PDF file from disk —" DB record is kept (soft delete)
        if ($doc->file_path && Storage::exists($doc->file_path)) {
            Storage::delete($doc->file_path);
        }

        $doc->update([
            'file_path'      => null,
            'revoked_by'     => auth()->id(),
            'revoked_reason' => $request->reason ?: 'Revoked by administrator',
        ]);

        $doc->delete(); // soft delete —" sets deleted_at

        $this->audit->log('certificate.revoked', $doc);
        Cache::forget('cert_stats_' . current_school()?->id);

        $type = $doc instanceof Certificate ? 'Certificate' : 'Transcript';
        return back()->with('success', "{$type} revoked. The DB record is preserved for audit.");
    }

    public function restore(int|string $id)
    {
        $this->authorize('generate_certificates');

        $doc = Certificate::withTrashed()->find($id)
            ?? Transcript::withTrashed()->findOrFail($id);

        $doc->restore();
        $doc->update(['revoked_reason' => null, 'revoked_by' => null]);

        $this->audit->log('certificate.restored', $doc);
        Cache::forget('cert_stats_' . current_school()?->id);

        $type = $doc instanceof Certificate ? 'Certificate' : 'Transcript';
        return back()->with('success', "{$type} restored — it is now active again.");
    }

    public function download($id)
    {
        $this->authorize('generate_certificates');

        $doc = Certificate::find($id) ?? Transcript::findOrFail($id);

        if (!$doc->file_path || !Storage::exists($doc->file_path)) {
            return back()->withErrors(['error' => 'Document not generated yet.']);
        }

        $doc->update(['status' => 'downloaded', 'downloaded_at' => now()]);
        $this->audit->log('certificate.downloaded', $doc);

        Cache::forget('cert_stats_' . current_school()?->id);

        $type = $doc instanceof Certificate ? 'certificate' : 'transcript';
        return Storage::download($doc->file_path, "{$doc->student->index_number}_{$type}.pdf");
    }

    public function preview($id)
    {
        $this->authorize('generate_certificates');

        $doc = Certificate::find($id) ?? Transcript::findOrFail($id);

        if (!$doc->file_path || !Storage::exists($doc->file_path)) {
            abort(404, 'Document not generated yet.');
        }

        $type     = $doc instanceof Certificate ? 'certificate' : 'transcript';
        $filename = "{$doc->student->index_number}_{$type}.pdf";

        return response(Storage::get($doc->file_path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    // ── BULK ACTIONS ──────────────────────────────────────────────────────────

    public function bulkRegenerate(Request $request)
    {
        $this->authorize('generate_certificates');

        $request->validate([
            'ids'  => 'required|array|min:1|max:50',
            'ids.*'=> 'integer',
        ]);

        $done  = 0;
        $fails = 0;

        foreach ($request->ids as $id) {
            try {
                $doc = Certificate::find($id) ?? Transcript::find($id);
                if (!$doc) { $fails++; continue; }

                if ($doc instanceof Certificate) {
                    $this->service->generateCertificate($doc);
                } else {
                    $this->service->generateTranscript($doc);
                }
                $this->audit->log('certificate.regenerated', $doc);
                $done++;
            } catch (\Throwable) {
                $fails++;
            }
        }

        Cache::forget('cert_stats_' . current_school()?->id);

        $msg = "{$done} document(s) regenerated.";
        if ($fails) $msg .= " {$fails} failed.";
        return back()->with('success', $msg);
    }

    public function bulkRevoke(Request $request)
    {
        $this->authorize('generate_certificates');

        $request->validate([
            'ids'   => 'required|array|min:1|max:50',
            'ids.*' => 'integer',
            'reason'=> 'required|string|max:255',
        ]);

        $done = 0;

        foreach ($request->ids as $id) {
            $doc = Certificate::find($id) ?? Transcript::find($id);
            if (!$doc) continue;

            if ($doc->file_path && Storage::exists($doc->file_path)) {
                Storage::delete($doc->file_path);
            }

            $doc->update([
                'file_path'      => null,
                'revoked_by'     => auth()->user()?->id,
                'revoked_reason' => $request->reason,
            ]);
            $doc->delete();
            $this->audit->log('certificate.revoked', $doc);
            $done++;
        }

        Cache::forget('cert_stats_' . current_school()?->id);
        return back()->with('success', "{$done} document(s) revoked.");
    }

    public function bulkDownload(Request $request)
    {
        $this->authorize('generate_certificates');

        $request->validate([
            'ids'  => 'required|array|min:1|max:50',
            'ids.*'=> 'integer',
        ]);

        $zipPath = storage_path('app/tmp/bulk_docs_' . now()->timestamp . '.zip');
        @mkdir(dirname($zipPath), 0755, true);

        $zip   = new \ZipArchive();
        $added = 0;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['error' => 'Could not create ZIP file.']);
        }

        foreach ($request->ids as $id) {
            $doc = Certificate::find($id) ?? Transcript::find($id);
            if (!$doc || !$doc->file_path || !Storage::exists($doc->file_path)) continue;

            $type     = $doc instanceof Certificate ? 'certificate' : 'transcript';
            $filename = ($doc->student?->index_number ?? 'doc') . "_{$type}.pdf";
            $zip->addFromString($filename, Storage::get($doc->file_path));

            $doc->update(['status' => 'downloaded', 'downloaded_at' => now()]);
            $this->audit->log('certificate.downloaded', $doc);
            $added++;
        }

        $zip->close();
        Cache::forget('cert_stats_' . current_school()?->id);

        if ($added === 0) {
            @unlink($zipPath);
            return back()->withErrors(['error' => 'None of the selected documents have a generated PDF.']);
        }

        return response()->download($zipPath, 'documents_' . now()->format('Y-m-d') . '.zip')
            ->deleteFileAfterSend(true);
    }
}



