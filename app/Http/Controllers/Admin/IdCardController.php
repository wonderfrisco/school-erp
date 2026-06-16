<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\BulkIDCardJob;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Services\IdCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class IdCardController extends Controller
{
    public function __construct(private IdCardService $service) {}

    public function index()
    {
        $this->authorize('generate_id_cards');

        $school = current_school();

        $classes       = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $programs      = Program::orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $departments   = Department::orderBy('name')->get();

        // Stats — admitted students only (admission_status = 'admitted')
        $totalStudents    = Student::where('is_active', true)->admitted()->count();
        $studentsWithPhoto = Student::where('is_active', true)->admitted()->whereNotNull('passport_photo')->where('passport_photo', '!=', '')->count();
        $totalStaff       = Staff::where('status', 'active')->count();
        $staffWithPhoto   = Staff::where('status', 'active')->whereNotNull('photo')->where('photo', '!=', '')->count();

        return view('admin.idcards.index', compact(
            'school', 'classes', 'programs', 'academicYears', 'departments',
            'totalStudents', 'studentsWithPhoto', 'totalStaff', 'staffWithPhoto'
        ));
    }

    // ─── AJAX: Search students ────────────────────────────────────────────────

    public function searchStudents(Request $request): JsonResponse
    {
        $this->authorize('generate_id_cards');

        $q = $request->query('q', '');

        $students = Student::where('is_active', true)
            ->admitted()
            ->with(['class:id,name', 'program:id,name', 'house:id,name'])
            ->where(function ($query) use ($q) {
                $query->where('full_name', 'like', "%{$q}%")
                      ->orWhere('index_number', 'like', "%{$q}%");
            })
            ->orderBy('full_name')
            ->limit(15)
            ->get(['id', 'full_name', 'index_number', 'student_id_number', 'class_id', 'program_id', 'house_id', 'status', 'admission_date', 'passport_photo']);

        return response()->json($students->map(fn($s) => [
            'id'               => $s->id,
            'full_name'        => $s->full_name,
            'index_number'     => $s->index_number,
            'student_id_number'=> $s->student_id_number,
            'class'            => $s->class?->name,
            'program'          => $s->program?->name,
            'program_id'       => $s->program_id,
            'house'            => $s->house?->name,
            'status'           => $s->status ? ucwords(str_replace(['_', '-'], ' ', $s->status)) : 'Active',
            'expiry_date'      => ($s->admission_date ?? now())->copy()->addYears(3)->format('d M Y'),
            'has_photo'        => (bool) $s->passport_photo,
            'photo_url'        => $s->passport_photo ? route('admin.admission.photo', $s->id) : null,
        ]));
    }

    // ─── AJAX: Search staff ───────────────────────────────────────────────────

    public function searchStaff(Request $request): JsonResponse
    {
        $this->authorize('generate_id_cards');

        $q = $request->query('q', '');

        $staff = Staff::where('status', 'active')
            ->with(['department:id,name', 'subjects.subject:id,name'])
            ->where(function ($query) use ($q) {
                $query->where('full_name', 'like', "%{$q}%")
                      ->orWhere('staff_number', 'like', "%{$q}%");
            })
            ->orderBy('full_name')
            ->limit(15)
            ->get(['id', 'full_name', 'staff_number', 'department', 'department_id', 'employment_type', 'specialization', 'photo']);

        return response()->json($staff->map(fn($s) => [
            'id'           => $s->id,
            'full_name'    => $s->full_name,
            'staff_number' => $s->staff_number,
            // Use getRelation() to access the eager-loaded Dept model (the 'department'
            // string column would otherwise shadow the relationship in getAttribute())
            'department'   => $s->getRelation('department')?->name ?? ($s->getAttributes()['department'] ?? null),
            'designation'  => $s->specialization ?: ucfirst(str_replace('-', ' ', $s->employment_type ?? 'Staff')),
            'type'         => ucfirst(str_replace('-', ' ', $s->employment_type ?? '')),
            'subjects_list'=> $s->subjects->pluck('subject.name')->filter()->unique()->take(3)->implode(', ') ?: null,
            'has_photo'    => (bool) $s->photo,
            'photo_url'    => $s->photo ? route('admin.staff.photo', $s->id) : null,
        ]));
    }

    // ─── AJAX: Count matching students for bulk preview ──────────────────────

    public function countStudents(Request $request): JsonResponse
    {
        $this->authorize('generate_id_cards');

        $query = Student::where('is_active', true)->admitted();

        if ($request->filled('program_id')) {
            $query->where('program_id', $request->integer('program_id'));
        }
        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }
        if ($request->filled('class_ids')) {
            $ids = array_filter(array_map('intval', (array) $request->input('class_ids')));
            if ($ids) $query->whereIn('class_id', $ids);
        }

        return response()->json(['count' => $query->count()]);
    }

    // ─── AJAX: Bulk job status ────────────────────────────────────────────────

    public function bulkStatus(Request $request): JsonResponse
    {
        $this->authorize('generate_id_cards');

        $type     = in_array($request->query('type'), ['student', 'staff']) ? $request->query('type') : 'student';
        $cacheKey = "bulk_idcards_{$type}_" . auth()->id();
        $result   = Cache::get($cacheKey);

        if (!$result) {
            return response()->json(['state' => 'none']);
        }

        return response()->json([
            'state'      => $result['done'] ? 'done' : 'running',
            'count'      => $result['count'] ?? 0,
            'total'      => $result['total'] ?? null,
            'zip_ready'  => $result['done'] && !empty($result['zip']) && file_exists($result['zip']),
            'started_at' => $result['started_at'] ?? null,
            'queued_at'  => $result['queued_at']  ?? null,
        ]);
    }

    // ─── Cancel / reset bulk job ──────────────────────────────────────────────

    public function cancelBulk(Request $request): JsonResponse
    {
        $this->authorize('generate_id_cards');

        $type     = in_array($request->input('type'), ['student', 'staff']) ? $request->input('type') : 'student';
        $cacheKey = "bulk_idcards_{$type}_" . auth()->id();
        Cache::forget($cacheKey);

        return response()->json(['ok' => true]);
    }

    // ─── Generate single ID card ──────────────────────────────────────────────

    public function generate(Request $request, string $type, int $id)
    {
        $this->authorize('generate_id_cards');

        $themeIndex = $request->query('theme') !== null ? (int) $request->query('theme') : null;

        $model = match($type) {
            'student' => Student::admitted()->with(['program', 'class', 'house'])->findOrFail($id),
            'staff'   => Staff::with(['department', 'subjects.subject'])->findOrFail($id),
            default   => abort(400, 'Invalid type'),
        };

        $path = $this->service->generate($model, $type, $themeIndex);

        $safeName  = Str::slug($model->full_name);
        $idNumber  = match($type) {
            'student' => str_replace(['/', '\\'], '-', $model->student_id_number ?? $model->index_number ?? $id),
            'staff'   => str_replace(['/', '\\'], '-', $model->staff_number ?? $id),
            default   => $id,
        };
        $filename = ucfirst($type) . '_ID_Card_' . $safeName . '_' . $idNumber . '.pdf';

        return response()->download($path, $filename);
    }

    // ─── Queue bulk generation ────────────────────────────────────────────────

    public function generateBulk(Request $request)
    {
        $this->authorize('generate_id_cards');

        $data = $request->validate([
            'type'             => 'required|in:student,staff',
            'class_ids'        => 'nullable|array',
            'class_ids.*'      => 'exists:classes,id',
            'program_id'       => 'nullable|exists:programs,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'department_id'    => 'nullable|exists:departments,id',
            'theme_index'      => 'nullable|integer|min:0|max:15',
        ]);

        if ($data['type'] === 'student') {
            $query = Student::where('is_active', true)->admitted();

            if (!empty($data['class_ids'])) {
                $query->whereIn('class_id', $data['class_ids']);
            }
            if (!empty($data['program_id'])) {
                $query->where('program_id', $data['program_id']);
            }
            if (!empty($data['academic_year_id'])) {
                $query->where('academic_year_id', $data['academic_year_id']);
            }

            $ids = $query->pluck('id')->toArray();
        } else {
            $query = Staff::where('status', 'active');

            if (!empty($data['department_id'])) {
                $query->where('department_id', $data['department_id']);
            }

            $ids = $query->pluck('id')->toArray();
        }

        if (empty($ids)) {
            if ($request->ajax()) {
                return response()->json(['error' => 'No records found matching the selected filters.'], 422);
            }
            return back()->withErrors(['error' => 'No records found matching the selected filters.']);
        }

        // Build a descriptive download name that reflects the applied filters.
        if ($data['type'] === 'student') {
            $parts = ['Student_ID_Cards'];
            if (!empty($data['program_id'])) {
                $prog = Program::find($data['program_id']);
                $parts[] = $prog ? Str::slug($prog->name, '_') : 'Program_' . $data['program_id'];
            }
            if (!empty($data['class_ids'])) {
                $cnt = count($data['class_ids']);
                $parts[] = $cnt . '_Class' . ($cnt > 1 ? 'es' : '');
            }
            if (!empty($data['academic_year_id'])) {
                $ay = AcademicYear::find($data['academic_year_id']);
                if ($ay) $parts[] = preg_replace('/[^A-Za-z0-9]+/', '_', $ay->name);
            }
        } else {
            $parts = ['Staff_ID_Cards'];
            if (!empty($data['department_id'])) {
                $dept = Department::find($data['department_id']);
                $parts[] = $dept ? Str::slug($dept->name, '_') : 'Dept_' . $data['department_id'];
            }
        }
        $parts[] = count($ids) . '_Cards';
        $parts[] = now()->format('d_M_Y');
        $downloadName = implode('_', $parts) . '.zip';

        // Mark job as queued immediately so the status endpoint returns 'running'.
        // queued_at is stamped here so isStuck() can detect an un-processed job
        // even before the worker picks it up.
        $cacheKey = "bulk_idcards_{$data['type']}_" . auth()->id();
        Cache::put($cacheKey, [
            'done'          => false,
            'count'         => 0,
            'total'         => count($ids),
            'zip'           => null,
            'queued_at'     => now()->timestamp,
            'download_name' => $downloadName,
        ], 7200);

        $themeIndex = isset($data['theme_index']) ? (int) $data['theme_index'] : null;

        BulkIDCardJob::dispatch($data['type'], $ids, auth()->id(), $themeIndex)->onQueue(config('school-erp.queues.reports', 'reports'));

        if ($request->ajax()) {
            return response()->json(['ok' => true, 'total' => count($ids)]);
        }

        return back()->with('success', 'Bulk ID card generation queued for ' . count($ids) . ' records. Use the status tracker below.');
    }

    // ─── Download bulk ZIP ────────────────────────────────────────────────────

    public function download(Request $request)
    {
        $this->authorize('generate_id_cards');

        $type     = in_array($request->query('type'), ['student', 'staff']) ? $request->query('type') : 'student';
        $cacheKey = "bulk_idcards_{$type}_" . auth()->id();
        $result   = Cache::get($cacheKey);

        if (!$result || !$result['done'] || !file_exists($result['zip'])) {
            return back()->withErrors(['error' => 'Bulk download not ready yet. Please wait and try again.']);
        }

        $downloadName = $result['download_name'] ?? ('ID_Cards_' . ucfirst($type) . '_' . now()->format('d_M_Y') . '.zip');

        return response()->download($result['zip'], $downloadName)
            ->deleteFileAfterSend(false);
    }
}
