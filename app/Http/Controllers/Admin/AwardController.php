<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{StudentAward, Student, SchoolClass};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AwardController extends Controller {
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View|\Illuminate\Http\Response {
        $this->authorize('view_awards');

        $awards = StudentAward::with(['student.class'])
            ->when($request->student_id, fn($q) => $q->where('student_id', $request->student_id))
            ->when(!$request->student_id && $request->search, fn($q) =>
                $q->whereHas('student', fn($s) =>
                    $s->where('full_name', 'like', "%{$request->search}%")
                     ->orWhere('index_number', 'like', "%{$request->search}%")
                ))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->level,    fn($q) => $q->where('level', $request->level))
            ->when($request->class_id, fn($q) => $q->whereHas('student', fn($s) => $s->where('class_id', $request->class_id)))
            ->when($request->year,     fn($q) => $q->where('academic_year', $request->year))
            ->orderByDesc('awarded_at')
            ->paginate(config('school-erp.pagination.default', 20))
            ->withQueryString();

        $stats = [
            'total'    => StudentAward::count(),
            'academic' => StudentAward::where('category', 'academic')->count(),
            'sports'   => StudentAward::where('category', 'sports')->count(),
            'students' => StudentAward::distinct('student_id')->count('student_id'),
        ];

        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();

        $years = StudentAward::selectRaw('academic_year')
            ->whereNotNull('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        $studentsJson = Student::where('is_active', true)
            ->select('id', 'full_name', 'index_number', 'class_id')
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get()
            ->map(fn($s) => [
                'id'    => $s->id,
                'name'  => $s->full_name,
                'index' => $s->index_number,
                'class' => $s->class?->name ?? '',
            ])
            ->values()
            ->toJson();

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->view('admin.awards.index', compact(
                'awards', 'stats', 'classes', 'years', 'studentsJson'
            ));
        }

        return view('admin.awards.index', compact(
            'awards', 'stats', 'classes', 'years', 'studentsJson'
        ));
    }

    public function store(Request $request) {
        $this->authorize('manage_awards');

        $data = $request->validate([
            'student_id'    => 'required|exists:students,id',
            'title'         => 'required|string|max:200',
            'category'      => 'required|in:academic,sports,cultural,merit,other',
            'level'         => 'required|in:school,district,regional,national,international',
            'awarded_at'    => 'required|date',
            'academic_year' => 'nullable|string|max:9',
            'awarded_by'    => 'nullable|string|max:200',
            'description'   => 'nullable|string|max:1000',
            'is_featured'   => 'nullable|boolean',
        ]);

        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $award = StudentAward::create($data);
        $this->audit->log('awards.created', $award);

        return back()->with('success', 'Award added successfully.');
    }

    public function update(Request $request, StudentAward $award) {
        $this->authorize('manage_awards');

        $data = $request->validate([
            'student_id'    => 'required|exists:students,id',
            'title'         => 'required|string|max:200',
            'category'      => 'required|in:academic,sports,cultural,merit,other',
            'level'         => 'required|in:school,district,regional,national,international',
            'awarded_at'    => 'required|date',
            'academic_year' => 'nullable|string|max:9',
            'awarded_by'    => 'nullable|string|max:200',
            'description'   => 'nullable|string|max:1000',
            'is_featured'   => 'nullable|boolean',
        ]);

        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $award->update($data);
        $this->audit->log('awards.updated', $award);

        return back()->with('success', 'Award updated successfully.');
    }

    public function toggleFeatured(StudentAward $award) {
        $this->authorize('manage_awards');
        $award->update(['is_featured' => !$award->is_featured]);
        return response()->json(['featured' => $award->is_featured]);
    }

    public function destroy(StudentAward $award) {
        $this->authorize('manage_awards');
        $this->audit->log('awards.deleted', $award);
        $award->delete();
        return back()->with('success', 'Award deleted.');
    }
}
