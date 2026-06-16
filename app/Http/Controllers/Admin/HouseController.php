<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, House, Color, Gender, Program, SchoolClass, Student};
use App\Services\{AuditService, HouseService};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class HouseController extends Controller
{
    public function __construct(
        private HouseService $houseService,
        private AuditService $audit,
    ) {}

    // ── Access guards ───────────────────────────────────────────────────────
    //
    // Read/write scoping for the four house roles lives in User::houseAccess()
    // and House::scopeAccessibleBy()/accessibleBy(). Admins & headmaster are
    // unrestricted; senior house staff are gender-scoped; junior house staff
    // are scoped to their single assigned house.

    /** Abort 403 if the current user may not access this house. */
    private function guardHouse(House $house): void
    {
        abort_unless($house->accessibleBy(auth()->user()), 403,
            'You are not authorised to access this house.');
    }

    /** Gender values valid for create/update, or all three if unrestricted. */
    private function genderRule(): array
    {
        return auth()->user()->allowedHouseGenders() ?? ['male', 'female', 'mixed'];
    }

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view_houses');
        $activeYearId = AcademicYear::current()?->id;

        // year_id in URL → user selected a specific year; empty string → All Years; absent → active year
        $yearFilter = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $academicYears = AcademicYear::orderByDesc('start_date')->get(['id', 'name', 'is_active']);

        $houses = House::with(['color'])
            ->accessibleBy(auth()->user())
            ->withCount(['students as students_count' => fn($q) => $q
                ->where('is_active', true)
                ->when($yearFilter, fn($q) => $q->where('academic_year_id', $yearFilter))
            ])
            ->orderBy('name')
            ->get();

        $stats = [
            'total'    => $houses->count(),
            'students' => $houses->sum('students_count'),
            'capacity' => $houses->sum('capacity'),
            'open'     => $houses->where('is_closed', false)->count(),
        ];

        return view('admin.houses.index', compact('houses', 'stats', 'academicYears', 'yearFilter', 'activeYearId'));
    }

    // ── Create / Store ────────────────────────────────────────────────────────

    public function create()
    {
        $this->authorize('manage_houses');
        return view('admin.houses.create', [
            'colors'         => Color::all(),
            'allowedGenders' => auth()->user()->allowedHouseGenders(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_houses');
        $schoolId = auth()->user()->school_id;

        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100',
                               Rule::unique('houses')->where('school_id', $schoolId)],
            'gender'       => ['required', Rule::in($this->genderRule())],
            'color_id'     => 'nullable|exists:colors,id',
            'house_number' => 'nullable|integer|min:1',
            'capacity'     => 'required|integer|min:1',
            'is_closed'    => 'boolean',
        ], [
            'name.unique' => 'A house named ":input" already exists for your school.',
            'gender.in'   => 'You may only create houses for the gender(s) you manage.',
        ]);

        $data['is_closed'] = $request->boolean('is_closed');
        $house = House::create(array_merge($data, ['school_id' => $schoolId]));
        $this->audit->log('house.created', $house);

        return redirect()->route('admin.houses.index')->with('success', 'House created.');
    }

    // ── Show (with filters) ───────────────────────────────────────────────────

    public function show(House $house, Request $request)
    {
        $this->authorize('view_houses');
        $this->guardHouse($house);

        $activeYearId = AcademicYear::current()?->id;
        // has('year_id') = user explicitly submitted the dropdown (empty string = "All Years")
        // filled() would swallow empty string and silently revert to active year
        $yearFilter = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $students = Student::where('house_id', $house->id)
            ->where('is_active', true)
            ->when($yearFilter,                         fn($q) => $q->where('academic_year_id', $yearFilter))
            ->when($request->filled('class_id'),        fn($q) => $q->where('class_id', $request->integer('class_id')))
            ->when($request->filled('program_id'),      fn($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('boarding_status'), fn($q) => $q->where('status', $request->boarding_status))
            ->when($request->filled('search'),          fn($q) => $q->where(fn($sq) =>
                $sq->where('full_name', 'like', '%' . $request->search . '%')
                   ->orWhere('index_number', 'like', '%' . $request->search . '%')
            ))
            ->with(['class', 'guardians'])
            ->orderBy('full_name')
            ->paginate(config('school-erp.pagination.default', 20))
            ->appends([
                'year_id'         => $yearFilter ?? '',
                'class_id'        => $request->input('class_id', ''),
                'program_id'      => $request->input('program_id', ''),
                'boarding_status' => $request->input('boarding_status', ''),
                'search'          => $request->input('search', ''),
            ]);

        // Paginator total() reflects ALL active filters (avoids a redundant loadCount).
        $filteredCount = $students->total();

        $academicYears = AcademicYear::where('school_id', $house->school_id)
                             ->orderByDesc('start_date')->get(['id', 'name', 'is_active']);
        $classes       = SchoolClass::where('school_id', $house->school_id)
                             ->orderBy('level_number')->orderBy('name')->get(['id', 'name']);
        $programs      = Program::where('is_active', true)
                             ->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        // Reassignment targets: houses the user can access, open, and gender-compatible
        // with this house (male house → male/mixed; mixed → any accessible).
        $availableHouses = House::query()
            ->accessibleBy(auth()->user())
            ->where('is_closed', false)
            ->when($house->gender !== 'mixed', fn($q) =>
                $q->where(fn($sq) =>
                    $sq->where('gender', $house->gender)->orWhere('gender', 'mixed')
                )
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.houses.show', compact(
            'house', 'students', 'availableHouses',
            'academicYears', 'classes', 'programs',
            'yearFilter', 'activeYearId', 'filteredCount'
        ));
    }

    // ── Edit / Update ─────────────────────────────────────────────────────────

    public function edit(House $house)
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        return view('admin.houses.edit', [
            'house'          => $house,
            'colors'         => Color::all(),
            'allowedGenders' => auth()->user()->allowedHouseGenders(),
        ]);
    }

    public function update(Request $request, House $house): RedirectResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100',
                               Rule::unique('houses')->where('school_id', $house->school_id)->ignore($house->id)],
            'gender'       => ['required', Rule::in($this->genderRule())],
            'color_id'     => 'nullable|exists:colors,id',
            'capacity'     => 'required|integer|min:1',
            'house_number' => 'nullable|integer|min:1',
            'is_closed'    => 'boolean',
        ], [
            'name.unique' => 'Another house named ":input" already exists for your school.',
            'gender.in'   => 'You may only manage houses for the gender(s) you oversee.',
        ]);

        $house->update($data);
        $this->audit->log('house.updated', $house);

        return redirect()->route('admin.houses.show', $house)->with('success', 'House updated.');
    }

    // ── Reassign ──────────────────────────────────────────────────────────────

    public function reassign(Request $request): RedirectResponse
    {
        $this->authorize('reassign_houses');
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'house_id'   => 'required|exists:houses,id',
        ]);

        $student      = Student::findOrFail($request->student_id);
        $targetHouse  = House::findOrFail($request->house_id);
        $currentHouse = $student->house;

        // Both the student's current house (if any) and the destination must be
        // within the user's accessible set — protects the open POST endpoint.
        if ($currentHouse) {
            $this->guardHouse($currentHouse);
        }
        $this->guardHouse($targetHouse);

        $this->houseService->manualReassign($student, $targetHouse, auth()->user());

        return back()->with('success', "Student moved to {$targetHouse->name}.");
    }

    // ── Toggle closed ─────────────────────────────────────────────────────────

    public function toggleClosed(House $house): RedirectResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $house->update(['is_closed' => !$house->is_closed]);
        $label = $house->is_closed ? 'closed' : 're-opened';
        $this->audit->log('house.' . ($house->is_closed ? 'closed' : 'reopened'), $house);

        return back()->with('success', "{$house->name} has been {$label}.");
    }

    // ── Sync count ────────────────────────────────────────────────────────────

    public function syncCount(House $house): RedirectResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $activeYearId = AcademicYear::current()?->id;
        $this->houseService->syncCount($house, $activeYearId);
        $this->audit->log('house.count_synced', $house);

        return back()->with('success', "Occupancy count recalculated for {$house->name}.");
    }

    public function syncAllCounts(): RedirectResponse
    {
        $this->authorize('manage_houses');
        $schoolId     = auth()->user()->school_id;
        $activeYearId = AcademicYear::current()?->id;
        $count        = $this->houseService->syncAllCounts($schoolId, $activeYearId);

        return back()->with('success', "Occupancy recalculated for {$count} house(s).");
    }

    // ── Download list ─────────────────────────────────────────────────────────

    public function downloadList(House $house, Request $request, string $format = 'excel')
    {
        $this->authorize('view_houses');
        $this->guardHouse($house);

        $activeYearId = AcademicYear::current()?->id;
        $yearFilter   = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $students = Student::where('house_id', $house->id)
            ->where('is_active', true)
            ->when($yearFilter,                         fn($q) => $q->where('academic_year_id', $yearFilter))
            ->when($request->filled('class_id'),        fn($q) => $q->where('class_id', $request->integer('class_id')))
            ->when($request->filled('program_id'),      fn($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('boarding_status'), fn($q) => $q->where('status', $request->boarding_status))
            ->when($request->filled('search'),          fn($q) => $q->where(fn($sq) =>
                $sq->where('full_name', 'like', '%' . $request->search . '%')
                   ->orWhere('index_number', 'like', '%' . $request->search . '%')
            ))
            ->with(['class', 'program', 'guardians'])
            ->orderBy('full_name')
            ->get();

        $slug   = str_replace([' ', '/'], '_', strtolower($house->name));
        $school = $house->school ?? current_school();

        if ($format === 'pdf') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'admin.houses.list-pdf',
                compact('house', 'students', 'school')
            )->setPaper('A4', 'portrait');
            return $pdf->download("house_{$slug}_list.pdf");
        }

        return Excel::download(
            new \App\Exports\HouseStudentsExport($students, $house, $school?->name ?? ''),
            "house_{$slug}.xlsx"
        );
    }
}
