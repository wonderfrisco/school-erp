<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, AttendanceExcuse, Student, Term};
use App\Notifications\AttendanceExcuseStatusNotification;
use App\Services\AttendanceService;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AttendanceExcuseController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $this->authorize('view_attendance');

        $academicYears = AcademicYear::orderByDesc('id')->get();
        $terms         = Term::with('academicYear')->orderByDesc('id')->get();

        $activeTerm = $terms->firstWhere('is_active', true);
        $termId     = $request->filled('term_id') ? (int) $request->term_id : $activeTerm?->id;
        $yearId     = $request->filled('year_id') ? (int) $request->year_id : $activeTerm?->academic_year_id;

        if ($yearId && ! $termId) {
            $termId = $terms->firstWhere('academic_year_id', $yearId)?->id;
        }

        $term = $termId ? $terms->firstWhere('id', $termId) : null;

        $termsJson = $terms->map(fn($t) => [
            'id'      => $t->id,
            'name'    => $t->name,
            'year_id' => $t->academic_year_id,
            'active'  => (bool) $t->is_active,
        ])->values()->toJson();

        $excuses = AttendanceExcuse::with(['student.class', 'reviewedBy'])
            ->when($term, fn($q) => $q
                ->where('date', '>=', $term->start_date ?? '1970-01-01')
                ->where('date', '<=', $term->end_date   ?? now()->toDateString())
            )
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn($q) => $q->whereHas('student', fn($sq) =>
                $sq->where('full_name', 'like', '%' . $request->search . '%')
                   ->orWhere('index_number', 'like', '%' . $request->search . '%')
            ))
            ->orderByRaw("FIELD(status,'pending','approved','rejected')")
            ->orderByDesc('date')
            ->paginate(25)
            ->withQueryString();

        // Counts scoped to current term
        $baseCount = fn() => AttendanceExcuse::when($term, fn($q) =>
            $q->where('date', '>=', $term->start_date ?? '1970-01-01')
              ->where('date', '<=', $term->end_date   ?? now()->toDateString())
        );

        $counts = [
            'pending'  => (clone $baseCount())->where('status', 'pending')->count(),
            'approved' => (clone $baseCount())->where('status', 'approved')->count(),
            'rejected' => (clone $baseCount())->where('status', 'rejected')->count(),
        ];

        return view('admin.attendance.excuses', compact(
            'excuses', 'terms', 'academicYears', 'termId', 'yearId', 'term', 'termsJson', 'counts'
        ));
    }

    public function review(Request $request, AttendanceExcuse $excuse): RedirectResponse
    {
        $this->authorize('mark_attendance');
        $request->validate([
            'action'      => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $excuse->update([
            'status'      => $request->action,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'admin_notes' => $request->admin_notes,
        ]);

        // If approved, update the attendance record to 'excused'
        if ($request->action === 'approved') {
            $this->attendanceService->applyExcuse($excuse, auth()->id());
        }

        // Notify the submitting guardian
        $excuse->load('student');
        if ($excuse->user) {
            $excuse->user->notify(new AttendanceExcuseStatusNotification($excuse));
        }

        return back()->with('success', 'Excuse ' . $request->action . '.');
    }

    public function destroy(AttendanceExcuse $excuse): RedirectResponse
    {
        $this->authorize('mark_attendance');

        if ($excuse->document_path) {
            Storage::disk('public')->delete($excuse->document_path);
        }

        $excuse->delete();
        return back()->with('success', 'Excuse deleted.');
    }

    // ── Parent / Guardian submission ─────────────────────────────────────────

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'student_id'  => 'required|exists:students,id',
            'date'        => 'required|date|before_or_equal:today',
            'reason'      => 'required|string|max:1000',
            'document'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ]);

        $student   = Student::findOrFail($request->student_id);
        $classId   = $student->class_id;
        $docPath   = null;

        if ($request->hasFile('document')) {
            $docPath = $request->file('document')->store("excuses/{$student->school_id}", 'public');
        }

        $excuse = AttendanceExcuse::create([
            'school_id'         => $student->school_id,
            'student_id'        => $student->id,
            'class_id'          => $classId,
            'date'              => $request->date,
            'reason'            => $request->reason,
            'document_path'     => $docPath,
            'submitted_by_name' => auth()->user()?->name ?? $request->get('submitter_name', 'Parent'),
            'user_id'           => auth()->id(),
            'status'            => 'pending',
        ]);

        return back()->with('success', 'Excuse submitted and pending review.');
    }
}
