<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, AuditLog, House, HousePoint, Color, Program, SchoolClass, Staff, Student};
use App\Services\{AuditService, HouseService};
use Illuminate\Http\{JsonResponse, RedirectResponse, Request};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class HouseController extends Controller
{
    public function __construct(
        private HouseService $houseService,
        private AuditService $audit,
    ) {}

    // ── Access guards ───────────────────────────────────────────────────────────

    private function guardHouse(House $house): void
    {
        abort_unless($house->accessibleBy(auth()->user()), 403,
            'You are not authorised to access this house.');
    }

    private function genderRule(): array
    {
        return auth()->user()->allowedHouseGenders() ?? ['male', 'female', 'mixed'];
    }

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view_houses');
        $activeYearId = AcademicYear::current()?->id;

        $yearFilter = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        $academicYears = AcademicYear::orderByDesc('start_date')->get(['id', 'name', 'is_active']);

        $houses = House::with(['color', 'houseMasters:id,house_id,full_name,user_id,gender', 'houseMasters.user:id,is_active', 'houseMasters.user.roles:id,name'])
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
            'colors'         => Color::paletteFor(auth()->user()->school_id),
            'masterOptions'  => $this->masterOptions(),
            'allowedGenders' => auth()->user()->allowedHouseGenders(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage_houses');
        $schoolId = auth()->user()->school_id;

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100',
                                  Rule::unique('houses')->where('school_id', $schoolId)],
            'gender'          => ['required', Rule::in($this->genderRule())],
            'color_id'        => ['nullable', Rule::exists('colors', 'id')->where('school_id', $schoolId)],
            'custom_color_hex'  => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_color_name' => 'nullable|string|max:30',
            'house_masters'   => 'nullable|array',
            'house_masters.*' => ['integer', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'house_number'    => 'nullable|integer|min:1',
            'capacity'        => 'required|integer|min:1',
            'is_closed'       => 'boolean',
        ], [
            'name.unique' => 'A house named ":input" already exists for your school.',
            'gender.in'   => 'You may only create houses for the gender(s) you manage.',
        ]);

        $data['is_closed']  = $request->boolean('is_closed');
        $data['school_id']  = $schoolId;
        $data['color_id']   = $this->resolveColor($request, $schoolId);
        $masterIds = array_map('intval', $data['house_masters'] ?? []);
        unset($data['custom_color_hex'], $data['custom_color_name'], $data['house_masters']);

        $house = DB::transaction(function () use ($data, $masterIds) {
            $house = House::create($data);
            $this->syncMasters($house, $masterIds);
            return $house;
        });
        $this->audit->log('house.created', $house);

        return redirect()->route('admin.houses.index')->with('success', 'House created.');
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(House $house, Request $request)
    {
        $this->authorize('view_houses');
        $this->guardHouse($house);

        $house->loadMissing(['color', 'houseMasters.user.roles']);

        $activeYearId = AcademicYear::current()?->id;
        $yearFilter = $request->has('year_id')
            ? ($request->integer('year_id') ?: null)
            : $activeYearId;

        // Unfiltered count for the occupancy stats card
        $totalEnrolled = Student::where('house_id', $house->id)
            ->where('is_active', true)
            ->count();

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

        $academicYears = AcademicYear::where('school_id', $house->school_id)
                             ->orderByDesc('start_date')->get(['id', 'name', 'is_active']);
        $classes       = SchoolClass::where('school_id', $house->school_id)
                             ->orderBy('level_number')->orderBy('name')->get(['id', 'name']);
        $programs      = Program::where('is_active', true)
                             ->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        // Reassignment targets: accessible, open, NOT the current house.
        // Gender is included so the view can filter per-student.
        $availableHouses = House::query()
            ->accessibleBy(auth()->user())
            ->where('is_closed', false)
            ->where('id', '!=', $house->id)
            ->orderBy('name')
            ->get(['id', 'name', 'gender']);

        // Points summary (current academic year or all-time)
        $points = HousePoint::where('house_id', $house->id)
            ->with('awardedBy:id,name')
            ->orderByDesc('awarded_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $pointsTotal = HousePoint::where('house_id', $house->id)->sum('points');

        $pointCategories = ['academic', 'sports', 'culture', 'behavior', 'general'];

        // Recent audit log entries for this house
        $auditLogs = AuditLog::withoutGlobalScope('school')
            ->where('model_type', House::class)
            ->where('model_id', $house->id)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return view('admin.houses.show', compact(
            'house', 'students', 'availableHouses',
            'academicYears', 'classes', 'programs',
            'yearFilter', 'activeYearId', 'totalEnrolled',
            'points', 'pointsTotal', 'pointCategories',
            'auditLogs'
        ));
    }

    // ── Edit / Update ─────────────────────────────────────────────────────────

    public function edit(House $house)
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        return view('admin.houses.edit', [
            'house'          => $house->loadMissing(['color', 'houseMasters.user.roles']),
            'colors'         => Color::paletteFor($house->school_id),
            'masterOptions'  => $this->masterOptions($house),
            'allowedGenders' => auth()->user()->allowedHouseGenders(),
        ]);
    }

    public function update(Request $request, House $house): RedirectResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100',
                                  Rule::unique('houses')->where('school_id', $house->school_id)->ignore($house->id)],
            'gender'          => ['required', Rule::in($this->genderRule())],
            'color_id'        => ['nullable', Rule::exists('colors', 'id')->where('school_id', $house->school_id)],
            'custom_color_hex'  => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_color_name' => 'nullable|string|max:30',
            'house_masters'   => 'nullable|array',
            'house_masters.*' => ['integer', Rule::exists('staff', 'id')->where('school_id', $house->school_id)],
            'capacity'        => 'required|integer|min:1',
            'house_number'    => 'nullable|integer|min:1',
            'is_closed'       => 'boolean',
        ], [
            'name.unique' => 'Another house named ":input" already exists for your school.',
            'gender.in'   => 'You may only manage houses for the gender(s) you oversee.',
        ]);

        $data['color_id']        = $this->resolveColor($request, $house->school_id);
        $masterIds = array_map('intval', $data['house_masters'] ?? []);
        unset($data['custom_color_hex'], $data['custom_color_name'], $data['house_masters']);

        DB::transaction(function () use ($house, $data, $masterIds) {
            $house->update($data);
            $this->syncMasters($house, $masterIds);
        });
        $this->audit->log('house.updated', $house);

        return redirect()->route('admin.houses.show', $house)->with('success', 'House updated.');
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(House $house): RedirectResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $studentCount = Student::where('house_id', $house->id)->where('is_active', true)->count();
        if ($studentCount > 0) {
            return back()->with('error', "Cannot delete {$house->name} — {$studentCount} active student(s) are assigned. Reassign or unassign them first.");
        }

        $name = $house->name;
        $this->audit->log('house.deleted', $house, $house->toArray(), null, "House '{$name}' deleted.");
        $house->delete();

        return redirect()->route('admin.houses.index')->with('success', "House \"{$name}\" deleted.");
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

        if ($currentHouse) {
            $this->guardHouse($currentHouse);
        }
        $this->guardHouse($targetHouse);

        // Gender guard: prevent moving a student to an incompatible house
        if ($targetHouse->gender !== 'mixed' && $student->gender && $targetHouse->gender !== $student->gender) {
            return back()->with('error', "Cannot move {$student->full_name} to {$targetHouse->name} — gender mismatch.");
        }

        $this->houseService->manualReassign($student, $targetHouse, auth()->user());

        return back()->with('success', "Student moved to {$targetHouse->name}.");
    }

    // ── Unassign student ──────────────────────────────────────────────────────

    public function unassign(Request $request): JsonResponse
    {
        $this->authorize('reassign_houses');
        $request->validate(['student_id' => 'required|exists:students,id']);

        $student = Student::findOrFail($request->student_id);
        if ($student->house_id) {
            $this->guardHouse($student->house);
        }

        $this->houseService->unassign($student, auth()->user());

        return response()->json(['message' => "{$student->full_name} removed from house."]);
    }

    // ── Bulk transfer ─────────────────────────────────────────────────────────

    public function bulkTransfer(Request $request): JsonResponse
    {
        $this->authorize('reassign_houses');
        $request->validate([
            'student_ids'   => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'house_id'      => 'required|exists:houses,id',
        ]);

        $targetHouse = House::findOrFail($request->house_id);
        $this->guardHouse($targetHouse);

        if ($targetHouse->is_closed) {
            return response()->json(['message' => 'Target house is closed.'], 422);
        }

        $moved = $this->houseService->bulkTransfer(
            $request->student_ids, $targetHouse, auth()->user()
        );

        return response()->json(['message' => "{$moved} student(s) transferred to {$targetHouse->name}."]);
    }

    // ── House points ──────────────────────────────────────────────────────────

    public function storePoint(Request $request, House $house): JsonResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        $data = $request->validate([
            'points'      => 'required|integer|min:-9999|max:9999|not_in:0',
            'category'    => 'required|in:academic,sports,culture,behavior,general',
            'description' => 'nullable|string|max:255',
        ]);

        $point = $this->houseService->awardPoints(
            $house, $data['points'], $data['category'], $data['description'] ?? null, auth()->user()
        );

        return response()->json([
            'message' => 'Points recorded.',
            'point'   => [
                'id'          => $point->id,
                'points'      => $point->points,
                'category'    => $point->category,
                'description' => $point->description,
                'awarded_at'  => $point->awarded_at->format('d M Y'),
                'awarded_by'  => auth()->user()->name,
            ],
        ]);
    }

    public function destroyPoint(House $house, HousePoint $point): JsonResponse
    {
        $this->authorize('manage_houses');
        $this->guardHouse($house);

        abort_unless($point->house_id === $house->id, 404);

        $this->audit->log('house.points_deleted', $house, ['points' => $point->points, 'category' => $point->category]);
        $point->delete();

        return response()->json(['message' => 'Points entry removed.']);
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

    // ── Private helpers ───────────────────────────────────────────────────────

    /** The colour chosen on the form: a custom colour wins over a palette swatch. */
    private function resolveColor(Request $request, int $schoolId): ?int
    {
        if ($request->filled('custom_color_hex')) {
            return Color::custom($schoolId, $request->input('custom_color_hex'), $request->input('custom_color_name'))->id;
        }

        return $request->filled('color_id') ? (int) $request->input('color_id') : null;
    }

    /**
     * Picker options for house masters (posted as staff ids). Staff already
     * over another house are labelled, since picking them moves them here, and
     * each option carries a warning if that person couldn't use the house yet.
     */
    private function masterOptions(?House $house = null)
    {
        // Staff have a status (not is_active) and a department (not a role).
        $staff = Staff::where('school_id', auth()->user()->school_id)
            ->where('status', 'active')
            ->with(['house:id,name', 'user:id,is_active', 'user.roles:id,name'])
            ->orderBy('full_name')
            ->get(['id', 'user_id', 'full_name', 'staff_number', 'department', 'house_id', 'gender']);

        $elsewhere = $staff->filter(fn ($s) => $s->house && $s->house_id !== $house?->id)
            ->mapWithKeys(fn ($s) => [$s->id => $s->house->name]);

        $warn = $staff->concat($house?->houseMasters ?? [])
            ->mapWithKeys(fn ($s) => [$s->id => $s->houseAccessIssue()['label'] ?? null]);

        return Staff::pickerOptions($staff, $house?->houseMasters ?? [], byStaff: true)
            ->map(fn ($o) => [
                ...$o,
                'sub'  => $o['sub'] . (isset($elsewhere[$o['id']]) ? ' · now in ' . $elsewhere[$o['id']] : ''),
                'warn' => $warn[$o['id']] ?? null,
            ]);
    }

    /** Make exactly these staff the house's masters (a staff member serves one house). */
    private function syncMasters(House $house, array $staffIds): void
    {
        Staff::where('house_id', $house->id)->whereNotIn('id', $staffIds ?: [0])->update(['house_id' => null]);
        if ($staffIds) {
            Staff::where('school_id', $house->school_id)->whereIn('id', $staffIds)->update(['house_id' => $house->id]);
        }
    }
}
