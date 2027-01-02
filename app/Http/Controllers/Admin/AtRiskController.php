<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\AtRiskService;
use App\Traits\HasGradeScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Students at risk this term, with printable letters to parents.
 * Letters are printed and sent home — no SMS is sent from here.
 */
class AtRiskController extends Controller
{
    use HasGradeScope;

    private const MAX_LETTERS = 300;

    public function __construct(private AtRiskService $atRisk) {}

    private function guard(): void
    {
        abort_unless(auth()->user()?->can('generate_reports') || auth()->user()?->can('view_class_results'), 403);
    }

    /** @return array{Term|null, int|null, int, float, \Illuminate\Support\Collection} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'term_id'  => 'nullable|integer',
            'class_id' => 'nullable|integer',
            'fail'     => 'nullable|integer|min:1|max:20',
            'drop'     => 'nullable|numeric|min:1|max:100',
        ]);

        $term = !empty($data['term_id']) ? Term::find($data['term_id']) : Term::where('is_active', true)->first();

        // Class teachers only see their own class.
        ['class_id' => $scopeClassId] = $this->getUserScope();
        $classId = $scopeClassId ?: (!empty($data['class_id']) ? (int) $data['class_id'] : null);

        $fail = (int) ($data['fail'] ?? $this->atRisk->failCount());
        $drop = (float) ($data['drop'] ?? $this->atRisk->dropPoints());

        $rows = $term ? $this->atRisk->find($term, $classId, $fail, $drop) : collect();

        return [$term, $classId, $fail, $drop, $rows];
    }

    public function index(Request $request): View
    {
        $this->guard();
        [$term, $classId, $fail, $drop, $rows] = $this->filters($request);
        ['class_id' => $scopeClassId] = $this->getUserScope();

        return view('admin.reports.at-risk', [
            'term'     => $term,
            'terms'    => Term::with('academicYear:id,name')->orderByDesc('start_date')->limit(12)->get(),
            'classes'  => $scopeClassId
                ? SchoolClass::whereKey($scopeClassId)->get(['id', 'name'])
                : SchoolClass::where('is_active', true)->orderBy('level_number')->orderBy('name')->get(['id', 'name']),
            'classId'  => $classId,
            'fail'     => $fail,
            'drop'     => $drop,
            'rows'     => $rows,
            'previous' => $term ? $this->atRisk->previousTerm($term) : null,
            'passMark' => current_school()?->passMark() ?? 50,
        ]);
    }

    /** One letter per student, to print and send home with the student. */
    public function letters(Request $request): View
    {
        $this->guard();
        $request->validate([
            'ids'    => 'nullable|array', 'ids.*' => 'integer',
            'note'   => 'nullable|string|max:1000',
            'signed' => 'nullable|string|max:80',
            'meet'   => 'nullable|string|max:200',
        ]);
        [$term, $classId, $fail, $drop, $rows] = $this->filters($request);

        if ($ids = $request->input('ids')) {
            $ids  = array_map('intval', $ids);
            $rows = $rows->filter(fn ($r) => in_array($r->student->id, $ids, true))->values();
        }
        $capped = $rows->count() > self::MAX_LETTERS;

        return view('admin.reports.at-risk-letters', [
            'school'   => current_school(),
            'term'     => $term,
            'rows'     => $rows->take(self::MAX_LETTERS),
            'capped'   => $capped,
            'passMark' => current_school()?->passMark() ?? 50,
            'note'     => trim((string) $request->input('note', '')),
            'signed'   => trim((string) $request->input('signed', '')) ?: 'Headmaster',
            'meet'     => trim((string) $request->input('meet', '')),
            'back'     => route('admin.reports.at-risk', array_filter(['term_id' => $term?->id, 'class_id' => $classId, 'fail' => $fail, 'drop' => $drop])),
        ]);
    }
}
