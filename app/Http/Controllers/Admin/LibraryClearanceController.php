<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\LibraryClearanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Who still owes the library (books out, unpaid fines), class by class, with printable lists and slips. */
class LibraryClearanceController extends Controller
{
    public function __construct(private LibraryClearanceService $clearance) {}

    public function index(Request $request): View
    {
        $this->authorize('view_library');
        [$classes, $class, $students, $owed] = $this->load($request);
        $show = in_array($request->show, ['owing', 'cleared', 'all'], true) ? $request->show : 'owing';
        $list = $students->filter(fn ($s) => match ($show) {
            'owing' => $owed->has($s->id), 'cleared' => ! $owed->has($s->id), default => true,
        })->values();

        // School-wide count so the page says where to look when the chosen class is clear.
        $schoolOwing = $this->clearance->outstanding(Student::where('is_active', true)->pluck('id'))->count();

        return view('admin.library.clearance', [
            'classes' => $classes, 'class' => $class, 'list' => $list, 'owed' => $owed, 'show' => $show,
            'total' => $students->count(), 'owingCount' => $owed->count(), 'schoolOwing' => $schoolOwing,
            'required' => $this->clearance->required(), 'clearance' => $this->clearance,
            'currency' => current_school()?->currency() ?? 'GHS',
        ]);
    }

    /** type=owing → recall list for the form teacher; type=slips → one clearance slip per cleared student. */
    public function print(Request $request): View
    {
        $this->authorize('view_library');
        [, $class, $students, $owed] = $this->load($request);
        $type = $request->type === 'slips' ? 'slips' : 'owing';
        $ids = collect($request->input('student_ids', []))->map(fn ($v) => (int) $v)->filter();
        if ($ids->isNotEmpty()) {
            $students = $students->whereIn('id', $ids->all())->values();
        }
        $list = $type === 'slips'
            ? $students->reject(fn ($s) => $owed->has($s->id))->values()
            : $students->filter(fn ($s) => $owed->has($s->id))->values();

        return view('admin.library.clearance-print', [
            'type' => $type, 'class' => $class, 'list' => $list, 'owed' => $owed, 'clearance' => $this->clearance,
            'school' => current_school(), 'currency' => current_school()?->currency() ?? 'GHS',
        ]);
    }

    private function load(Request $request): array
    {
        $classes = SchoolClass::where('is_active', true)->orderBy('level_number')->orderBy('name')->get(['id', 'name']);
        $class = $request->filled('class_id') ? $classes->firstWhere('id', (int) $request->class_id) : null;

        $students = Student::where('is_active', true)
            ->when($class, fn ($q) => $q->where('class_id', $class->id))
            ->when(! $class, fn ($q) => $q->whereHas('libraryBorrowings', fn ($b) => $b->where(fn ($w) => $w->whereNull('returned_date')
                ->orWhere(fn ($f) => $f->where('fine_amount', '>', 0)->where('fine_paid', false)->where('fine_waived', false)))))
            ->with('class:id,name')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'index_number', 'class_id']);

        return [$classes, $class, $students, $this->clearance->outstanding($students->pluck('id'))];
    }
}
