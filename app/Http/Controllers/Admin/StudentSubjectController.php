<?php

namespace App\Http\Controllers\Admin;

use App\Exports\StudentSubjectsTemplate;
use App\Http\Controllers\Controller;
use App\Imports\RawGridImport;
use App\Models\SchoolClass;
use App\Services\AuditService;
use App\Services\StudentSubjectService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * One class at a time: which students take which of the class's subjects.
 */
class StudentSubjectController extends Controller
{
    public function __construct(
        private StudentSubjectService $service,
        private AuditService $audit,
    ) {}

    private function guard(SchoolClass $class): void
    {
        $this->authorize('manage_classes');
        abort_unless($class->accessibleBy(auth()->user()), 403, 'You are not authorised to access this class.');
    }

    public function index(SchoolClass $class)
    {
        $this->guard($class);

        $subjects    = $this->service->classSubjects($class);
        $students    = $this->service->students($class);
        $assignments = $this->service->assignments($students, $subjects);
        $graded      = $this->service->gradedPairs($students->pluck('id')->all(), $subjects->pluck('id')->all());

        return view('admin.academic.student-subjects', [
            'class'       => $class,
            'subjects'    => $subjects,
            'students'    => $students->map(fn ($s) => [
                'id'    => $s->id,
                'name'  => $s->full_name,
                'index' => $s->index_number,
            ])->values(),
            'assignments' => (object) $assignments,
            'graded'      => (object) $graded,
            'focus'       => request()->integer('subject') ?: null,
        ]);
    }

    public function save(Request $request, SchoolClass $class)
    {
        $this->guard($class);

        $data = $request->validate([
            'changes'              => 'required|array|max:20000',
            'changes.*.student_id' => 'required|integer',
            'changes.*.subject_id' => 'required|integer',
            'changes.*.on'         => 'required|boolean',
            'confirm_graded'       => 'sometimes|boolean',
        ]);

        $result = $this->service->apply($class, $data['changes'], (bool) ($data['confirm_graded'] ?? false));

        if ($result['graded']) {
            return response()->json([
                'needs_confirm' => true,
                'graded'        => $result['graded'],
                'message'       => count($result['graded']) . ' of the subjects you are removing already have grades. '
                                 . 'The grades are kept, but those students will drop off that subject\'s grade sheet.',
            ], 409);
        }

        $this->logChange($class, $result, 'grid');

        return response()->json($result + [
            'message'     => $this->summary($result),
            'assignments' => $this->freshAssignments($class),
        ]);
    }

    public function fillRequired(SchoolClass $class)
    {
        $this->guard($class);

        $added = $this->service->fillRequired($class);
        $this->logChange($class, ['added' => $added, 'removed' => 0], 'fill-required');

        return back()->with('success', $added
            ? "Added {$added} missing core/required subject " . ($added === 1 ? 'entry' : 'entries') . " for {$class->name}."
            : "Every student in {$class->name} already has all core and required subjects.");
    }

    public function template(SchoolClass $class)
    {
        $this->guard($class);

        $subjects    = $this->service->classSubjects($class);
        $students    = $this->service->students($class);
        $assignments = $this->service->assignments($students, $subjects);

        $rows = $students->map(fn ($s) => [
            'index_number' => $s->index_number,
            'full_name'    => $s->full_name,
            'subject_ids'  => $assignments[$s->id] ?? [],
        ])->all();

        $name = preg_replace('/[^A-Za-z0-9_-]+/', '_', $class->name);

        return Excel::download(
            new StudentSubjectsTemplate($rows, $subjects->all(), current_school()?->name ?? '', $class->name),
            "student_subjects_{$name}.xlsx"
        );
    }

    public function import(Request $request, SchoolClass $class)
    {
        $this->guard($class);

        $request->validate([
            'file'           => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
            'confirm_graded' => 'sometimes|boolean',
        ]);

        $sheets = Excel::toArray(new RawGridImport(), $request->file('file'));
        $parsed = $this->service->changesFromSheet($class, $sheets[0] ?? []);

        if (!$parsed['columns']) {
            return back()->with('error', 'No subject columns for this class were found. Download the template for this class and fill that in.');
        }

        $result = $this->service->apply($class, $parsed['changes'], $request->boolean('confirm_graded'));

        if ($result['graded']) {
            return back()->with('error', count($result['graded']) . ' subject removals in the file already have grades, so nothing was saved. '
                . 'Tick "Also remove subjects that have grades" and upload again if that is what you want.');
        }

        $this->logChange($class, $result, 'import');

        $msg = $this->summary($result);
        if ($parsed['unmatched']) {
            $msg .= ' ' . count($parsed['unmatched']) . ' index number(s) in the file are not in this class and were skipped: '
                  . implode(', ', array_slice($parsed['unmatched'], 0, 8)) . (count($parsed['unmatched']) > 8 ? '…' : '') . '.';
        }

        return back()->with('success', $msg);
    }

    private function freshAssignments(SchoolClass $class): object
    {
        $subjects = $this->service->classSubjects($class);
        return (object) $this->service->assignments($this->service->students($class), $subjects);
    }

    private function summary(array $r): string
    {
        if (!$r['added'] && !$r['removed']) return 'No changes to save.';
        return trim(($r['added'] ? "Added {$r['added']}" : '')
            . ($r['added'] && $r['removed'] ? ', ' : '')
            . ($r['removed'] ? ($r['added'] ? 'removed' : 'Removed') . " {$r['removed']}" : ''))
            . ' subject ' . ($r['added'] + $r['removed'] === 1 ? 'entry' : 'entries') . '.';
    }

    private function logChange(SchoolClass $class, array $r, string $how): void
    {
        if (empty($r['added']) && empty($r['removed'])) return;
        $this->audit->log('student_subjects.updated', $class, null,
            ['added' => $r['added'], 'removed' => $r['removed'], 'via' => $how],
            "Student subjects changed for {$class->name}");
    }
}
