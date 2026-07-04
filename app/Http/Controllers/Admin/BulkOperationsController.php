<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, FeeWaiver, FinanceCategory, SchoolClass, Student, Term};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BulkOperationsController extends Controller
{
    public function __construct(private AuditService $audit)
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->canAny(['manage_fee_waivers', 'manage_finance'])) abort(403);
            return $next($request);
        });
    }

    public function index(): View
    {
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $terms = Term::orderByDesc('start_date')->get(['id', 'name']);
        $years = AcademicYear::orderByDesc('start_date')->get(['id', 'name']);
        $feeCategories = FinanceCategory::where('type', 'income')->orderBy('name')->get(['id', 'name']);

        $currentYear = AcademicYear::current();
        $activeTerm = Term::where('is_active', true)->first();

        $recentWaivers = FeeWaiver::with(['student', 'feeCategory', 'approver'])
            ->orderByDesc('created_at')->limit(20)->get();

        return view('admin.bulk-operations.index', compact(
            'classes', 'terms', 'years', 'feeCategories', 'currentYear', 'activeTerm', 'recentWaivers'
        ));
    }

    public function bulkFeeWaiver(Request $request)
    {
        $this->authorize('manage_fee_waivers');

        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'fee_category_id' => 'nullable|exists:finance_categories,id',
            'term_id' => 'nullable|exists:terms,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'waiver_type' => 'required|in:full,partial,percentage',
            'amount' => 'nullable|numeric|min:0',
            'percentage' => 'nullable|numeric|min:0|max:100',
            'reason' => 'required|string|max:500',
        ]);

        $count = 0;
        foreach ($data['student_ids'] as $studentId) {
            FeeWaiver::create([
                'school_id' => auth()->user()->school_id,
                'student_id' => $studentId,
                'fee_category_id' => $data['fee_category_id'],
                'term_id' => $data['term_id'],
                'academic_year_id' => $data['academic_year_id'],
                'waiver_type' => $data['waiver_type'],
                'amount' => $data['waiver_type'] === 'partial' ? $data['amount'] : null,
                'percentage' => $data['waiver_type'] === 'percentage' ? $data['percentage'] : null,
                'reason' => $data['reason'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            $count++;
        }

        $this->audit->log('bulk.fee_waiver', null, null, [
            'count' => $count,
            'waiver_type' => $data['waiver_type'],
            'reason' => $data['reason'],
        ], "Bulk fee waiver applied to {$count} students");

        return back()->with('success', "Fee waiver applied to {$count} student(s).");
    }

    public function searchStudents(Request $request)
    {
        $this->authorize('manage_fee_waivers');
        $q = $request->input('q', '');
        $classId = $request->input('class_id');

        $students = Student::where('is_active', true)
            ->where('admission_status', 'admitted')
            ->when($classId, fn($query) => $query->where('class_id', $classId))
            ->when($q, fn($query) => $query->where(function ($sq) use ($q) {
                $sq->where('full_name', 'like', "%{$q}%")
                   ->orWhere('index_number', 'like', "%{$q}%");
            }))
            ->with('class:id,name')
            ->orderBy('full_name')
            ->limit(50)->get(['id', 'full_name', 'index_number', 'class_id']);

        return response()->json($students->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->full_name,
            'index' => $s->index_number,
            'class' => $s->class?->name,
        ]));
    }

    public function revokeWaiver(FeeWaiver $waiver)
    {
        $this->authorize('manage_fee_waivers');
        $waiver->delete();
        return back()->with('success', 'Waiver revoked.');
    }
}
