<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdmissionStatus;
use App\Exports\FullStudentImportTemplate;
use App\Exports\ProtocolImportTemplate;
use App\Exports\StudentImportTemplate;
use App\Exports\StudentsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewDocumentRequest;
use App\Http\Requests\Admin\StoreStudentImportRequest;
use App\Imports\RawGridImport;
use App\Jobs\FullStudentImportJob;
use App\Jobs\ImportStudentsJob;
use App\Jobs\ProtocolImportJob;
use App\Models\AcademicYear;
use App\Models\Alumni;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Gender;
use App\Models\House;
use App\Models\ImportLog;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\SchoolProspectus;
use App\Models\Student;
use App\Models\StudentDownload;
use App\Repositories\Contracts\StudentRepositoryContract;
use App\Services\AdmissionLetterService;
use App\Services\AdmissionService;
use App\Services\AlumniService;
use App\Services\AuditService;
use App\Services\EnrolmentService;
use App\Services\HouseService;
use App\Services\StudentIdService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionController extends Controller
{
    /**
     * Canonical list of every request key that can narrow a student query.
     * Excludes sort / direction / per_page — those are added per-method where needed.
     * Add new filter keys here once; every method below picks them up automatically.
     */
    private const STUDENT_FILTER_KEYS = [
        'status', 'gender', 'program', 'boarding_status', 'search',
        'class_id', 'house_id', 'is_protocol', 'is_full', 'exam_year',
        'agg_min', 'agg_max', 'academic_year_id', 'admitted_from', 'admitted_to',
        'guardian',
    ];

    public function __construct(
        private StudentRepositoryContract $students,
        private AdmissionService $admissionService,
        private AuditService $auditService,
        private EnrolmentService $enrolment,
        private AlumniService $alumni,
    ) {}

    /**
     * Admin admission dashboard — returns JSON for AJAX, Blade for full page.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $filters = $request->only(array_merge(self::STUDENT_FILTER_KEYS, ['sort', 'direction']));
        $perPage = $request->integer('per_page', 20);
        $paginator = $this->students->paginate($perPage, $filters, ['class', 'house']);

        // Count queries apply the same non-dimension filters so stat cards update with every filter.
        // We exclude 'status' and 'is_protocol' because those ARE the dimensions being counted.
        $countFilters = array_diff_key($filters, array_flip(['status', 'is_protocol', 'sort', 'direction']));
        $countBase = $this->students->countQuery($countFilters);
        $statusCounts = (clone $countBase)->selectRaw('admission_status, COUNT(*) as count')
            ->groupBy('admission_status')->pluck('count', 'admission_status');
        $gesCount = (clone $countBase)->where('is_protocol', false)->count();
        $protocolCount = (clone $countBase)->where('is_protocol', true)->count();
        $totalCount = (clone $countBase)->count();
        $notAdmittedCount = (clone $countBase)->whereIn('admission_status', AdmissionStatus::nonAdmitted())->count();

        $studentData = $this->transformStudents($paginator->getCollection());
        $meta = [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'per_page' => $paginator->perPage(),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'students' => $studentData,
                'meta' => $meta,
                'status_counts' => $statusCounts,
                'ges_count' => $gesCount,
                'protocol_count' => $protocolCount,
                'total_count' => $totalCount,
                'not_admitted_count' => $notAdmittedCount,
            ]);
        }

        $classes = SchoolClass::orderBy('level_number')->orderBy('name')->get(['id', 'name']);
        $programs = Program::orderBy('name')->get(['id', 'name']);
        $houses = House::orderBy('name')->get(['id', 'name']);
        $examYears = Student::whereNotNull('exam_year')->distinct()->orderByDesc('exam_year')->pluck('exam_year');
        $academicYears = AcademicYear::where('school_id', auth()->user()?->school_id)
            ->orderByDesc('start_date')->get(['id', 'name', 'is_active']);

        return view('admin.admission.index', compact(
            'studentData', 'meta', 'filters', 'statusCounts', 'gesCount', 'protocolCount',
            'totalCount', 'notAdmittedCount',
            'classes', 'programs', 'houses', 'examYears', 'perPage', 'academicYears'
        ));
    }

    private function transformStudents(Collection $collection): array
    {
        return $collection->map(fn ($s) => [
            'id' => $s->id,
            'full_name' => $s->full_name,
            'index_number' => $s->index_number,
            'gender' => $s->gender,
            'aggregate' => $s->aggregate,
            'status' => $s->status,
            'program' => $s->program?->name,
            'admission_status' => $s->admission_status,
            'class_name' => $s->class?->name,
            'house_name' => $s->house?->name,
            'is_full' => (bool) $s->is_full,
            'date_of_birth' => $s->date_of_birth?->format('d M Y'),
            'admitted_at' => $s->admitted_at?->format('d M Y'),
            'age' => $s->date_of_birth?->age,
            'basic_school' => $s->basic_school,
            'contact' => $s->contact,
            'exam_year' => $s->exam_year,
            'raw_score' => $s->raw_score !== null ? ($s->raw_score == (int) $s->raw_score ? (int) $s->raw_score : (float) $s->raw_score) : null,
            'passport_photo' => $s->passport_photo ? Storage::url($s->passport_photo) : null,
            'is_protocol' => (bool) $s->is_protocol,
            'created_at' => $s->created_at?->format('Y-m-d'),
            'days_pending' => ($s->admission_status !== AdmissionStatus::Admitted->value && $s->created_at)
                                  ? (int) now()->diffInDays($s->created_at) : null,
        ])->toArray();
    }

    public function export(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $filters = $request->only(array_merge(self::STUDENT_FILTER_KEYS, ['sort', 'direction']));

        if ($request->filled('ids')) {
            $filters['ids'] = array_map('intval', (array) $request->input('ids'));
        }

        // Determine mode based on admission statuses in the filtered set
        $statuses = $this->students->all($filters, [])
            ->pluck('admission_status')
            ->unique()
            ->values();

        $allAdmitted = $statuses->count() === 1 && $statuses->first() === AdmissionStatus::Admitted->value;

        $with = $allAdmitted
            ? ['class', 'house', 'guardians']
            : ['guardians'];

        $students = $this->students->all($filters, $with);
        $mode = $allAdmitted ? 'full' : 'slim';
        $schoolName = current_school()->name ?? '';

        $filename = ($allAdmitted ? 'admitted_students_' : 'students_').now()->format('Ymd_His').'.xlsx';

        return Excel::download(new StudentsExport($students, $mode, $schoolName), $filename);
    }

    public function edit(Student $student)
    {
        $this->authorize('edit_students');

        $student->load(['class', 'house', 'subjects']);
        $programs = Program::orderBy('name')->get(['id', 'name']);

        // Initial class list — scoped to student's current program if set, else all
        $classes = SchoolClass::where('is_active', true)
            ->when($student->program_id, fn ($q) => $q->where('program_id', $student->program_id))
            ->orderBy('level_number')->orderBy('name')
            ->get(['id', 'name']);

        $houses = House::orderBy('name')->get(['id', 'name', 'gender']);

        // Initial subject list — from the student's current class if set
        $classSubjects = collect();
        if ($student->class_id) {
            $cls = SchoolClass::find($student->class_id);
            if ($cls) {
                $classSubjects = $cls->subjects()
                    ->orderBy('class_subjects.sort_order')
                    ->orderBy('subjects.name')
                    ->get()
                    ->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'code' => $s->code,
                        'subject_type' => $s->pivot->subject_type,
                        'elective_group' => $s->pivot->elective_group,
                    ]);
            }
        }

        $studentSubjectIds = $student->subjects->pluck('id')->toArray();

        return view('admin.admission.edit', compact(
            'student', 'classes', 'programs', 'houses', 'classSubjects', 'studentSubjectIds'
        ));
    }

    public function update(Request $request, Student $student)
    {
        $this->authorize('edit_students');

        // House / boarding-type placement is admin-only (see manage_houses) — headmaster
        // and assistant-headmaster tiers don't see this row on the form at all.
        $canManageHouses = $request->user()->can('manage_houses');

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'gender_id' => 'required|integer|exists:genders,id',
            'date_of_birth' => 'required|date',
            'contact' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber],
            'nationality' => 'required|string|max:100',
            'religion' => 'required|string|max:100',
            'hometown' => 'required|string|max:150',
            'basic_school' => 'nullable|string|max:200',
            'ghana_card_number' => 'nullable|string|max:50',
            'program_id' => 'required|integer|exists:programs,id',
            'class_id' => 'required|integer|exists:App\Models\SchoolClass,id',
            'house_id' => 'nullable|integer|exists:houses,id',
            'status' => [$canManageHouses ? 'required' : 'nullable', 'in:Day,Boarding'],
            'admission_status' => ['nullable', Rule::in(AdmissionStatus::values())],
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'integer|exists:subjects,id',
            'passport_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'remove_photo' => 'nullable|in:0,1',
        ]);

        $validated['full_name'] = strtoupper(trim($validated['full_name']));
        $validated['contact'] = \App\Support\PhoneNumber::forStorage($validated['contact']);

        $subjectIds = $validated['subject_ids'] ?? [];
        unset($validated['subject_ids'], $validated['remove_photo']);

        if (! $canManageHouses) {
            unset($validated['house_id'], $validated['status']);
        }

        if ($request->hasFile('passport_photo')) {
            if ($student->passport_photo) {
                Storage::disk('public')->delete($student->passport_photo);
            }
            $dir = "student-photos/{$student->school_id}";
            $filename = $dir.'/'.$student->id.'_'.time().'.jpg';
            Storage::disk('public')->makeDirectory($dir);
            Storage::disk('public')->putFileAs($dir, $request->file('passport_photo'), basename($filename));
            $validated['passport_photo'] = $filename;
        } elseif ($request->input('remove_photo') === '1' && $student->passport_photo) {
            Storage::disk('public')->delete($student->passport_photo);
            $validated['passport_photo'] = null;
        } else {
            unset($validated['passport_photo']);
        }

        $student->update($validated);

        $this->enrolment->sync(
            $student,
            $validated['class_id'] ?? null,
            $student->stream_id,
            $student->academic_year_id ?? AcademicYear::current()?->id
        );

        // Sync student subjects with pivot data from class_subjects
        $classId = $validated['class_id'] ?? null;
        if ($classId && ! empty($subjectIds)) {
            $cls = SchoolClass::find($classId);
            if ($cls) {
                $pivotData = $cls->subjects()
                    ->whereIn('subjects.id', $subjectIds)
                    ->get()
                    ->mapWithKeys(fn ($s) => [$s->id => [
                        'class_id' => $classId,
                        'subject_type' => $s->pivot->subject_type,
                        'elective_group' => $s->pivot->elective_group,
                    ]]);
                $student->subjects()->sync($pivotData);
            }
        } else {
            $student->subjects()->detach();
        }

        $this->auditService->log('student.updated', $student);

        return redirect()->route('admin.admission.edit', $student)
            ->with('success', "{$student->full_name} updated successfully.");
    }

    public function destroy(Student $student)
    {
        $this->authorize('delete_students');

        if ($student->admission_status === AdmissionStatus::Admitted->value) {
            return back()->withErrors(['delete' => 'Admitted students cannot be deleted.']);
        }

        $name = $student->full_name;
        $student->delete();

        $this->auditService->log('student.deleted', null, null, ['name' => $name]);

        if (request()->expectsJson()) {
            return response()->json(['message' => "{$name} has been removed."]);
        }

        return redirect()->route('admin.admission.index')
            ->with('success', "{$name} has been removed.");
    }

    public function bulkAdmit(Request $request)
    {
        $this->authorize('admit_students');

        if ($request->boolean('select_all_matching')) {
            $filters = $request->only(self::STUDENT_FILTER_KEYS);
            $ids = $this->students->all($filters, [])->pluck('id')->toArray();
        } else {
            $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
            $ids = $request->ids;
        }

        $admitted = 0;
        Student::whereIn('id', $ids)
            ->where('admission_status', AdmissionStatus::DocumentsUploaded->value)
            ->each(function (Student $student) use (&$admitted) {
                $this->admissionService->admitStudent($student);
                $admitted++;
            });

        if ($request->expectsJson()) {
            return response()->json(['message' => "{$admitted} student(s) admitted successfully.", 'count' => $admitted]);
        }

        return back()->with('success', "{$admitted} student(s) admitted successfully.");
    }

    public function bulkAssignClass(Request $request)
    {
        $this->authorize('admit_students');

        $request->validate([
            'class_id' => 'required|integer|exists:App\Models\SchoolClass,id',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $ids = $request->boolean('select_all_matching')
            ? $this->students->all($request->only(array_values(array_diff(self::STUDENT_FILTER_KEYS, ['class_id']))), [])->pluck('id')->toArray()
            : array_map('intval', (array) $request->input('ids', []));

        $classId = $request->integer('class_id');
        $schoolId = auth()->user()->school_id;
        $yearId = AcademicYear::current()?->id;

        $count = Student::whereIn('id', $ids)->update(['class_id' => $classId]);

        if ($yearId) {
            $this->enrolment->syncBulk($ids, $classId, $schoolId, $yearId);
        }

        return response()->json(['message' => "{$count} student(s) assigned to class.", 'count' => $count]);
    }

    public function bulkAssignHouse(Request $request)
    {
        $this->authorize('admit_students');

        $request->validate([
            'house_id' => 'required|integer|exists:houses,id',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $house = House::findOrFail($request->integer('house_id'));

        // Enforce the same gender-based access rules as the HouseController
        abort_unless($house->accessibleBy(auth()->user()), 403,
            'You are not authorised to assign students to this house.');

        $ids = $request->boolean('select_all_matching')
            ? $this->students->all($request->only(array_values(array_diff(self::STUDENT_FILTER_KEYS, ['house_id']))), [])->pluck('id')->toArray()
            : array_map('intval', (array) $request->input('ids', []));

        $count = Student::whereIn('id', $ids)->update(['house_id' => $house->id]);

        // Recalculate the stored counter so house capacity badges stay accurate
        if ($count > 0) {
            app(HouseService::class)->syncCount(
                $house,
                AcademicYear::current()?->id
            );
        }

        return response()->json(['message' => "{$count} student(s) assigned to house.", 'count' => $count]);
    }

    public function bulkStatusChange(Request $request)
    {
        $this->authorize('admit_students');

        $request->validate([
            'admission_status' => ['required', Rule::in(AdmissionStatus::nonAdmitted())],
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $ids = $request->boolean('select_all_matching')
            ? $this->students->all($request->only(self::STUDENT_FILTER_KEYS), [])->pluck('id')->toArray()
            : array_map('intval', (array) $request->input('ids', []));

        $count = Student::whereIn('id', $ids)
            ->where('admission_status', '!=', AdmissionStatus::Admitted->value)
            ->update(['admission_status' => $request->input('admission_status')]);

        return response()->json(['message' => "{$count} student(s) status updated.", 'count' => $count]);
    }

    public function bulkResidentialStatus(Request $request)
    {
        $this->authorize('admit_students');

        $request->validate([
            'residential_status' => 'required|in:Day,Boarding',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
        ]);

        $ids = $request->boolean('select_all_matching')
            ? $this->students->all($request->only(self::STUDENT_FILTER_KEYS), [])->pluck('id')->toArray()
            : array_map('intval', (array) $request->input('ids', []));

        $count = Student::whereIn('id', $ids)->update(['status' => $request->input('residential_status')]);

        return response()->json(['message' => "{$count} student(s) changed to {$request->residential_status}.", 'count' => $count]);
    }

    /**
     * Show the import page.
     */
    public function importPage()
    {
        $this->authorize('import_students');
        $schoolId = auth()->user()?->school_id;
        try {
            $recentImports = ImportLog::where('school_id', $schoolId)
                ->with('user:id,name')
                ->latest()
                ->limit(5)
                ->get();
        } catch (\Throwable) {
            $recentImports = collect();
        }
        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'is_active']);

        return view('admin.admission.import', compact('recentImports', 'academicYears'));
    }

    /**
     * Show import template download.
     */
    public function importTemplate(Request $request)
    {
        $this->authorize('import_students');

        // If ZipArchive not available, offer CSV instead
        if (! extension_loaded('zip') || $request->get('format') === 'csv') {
            $headers = ['Index number', 'Exam year', 'Name', 'Gender', 'Date of birth',
                'Phone Number', 'Basic School', 'Region', 'District', 'Aggregate', 'Raw score',
                'Placed School', 'Placed Program', 'Placed Residence Type'];
            $sample = ['000111005225', '2025', 'HAKEEM ARIF MWINIBALLONO', 'male',
                '2011-12-16', '0246461575', 'NJA DEMONSTRATION JHS',
                'Upper West', 'Wa Municipal', '30', '300', 'LABONE SENIOR HIGH SCHOOL', 'GEN. SCI', 'Boarding'];

            return $this->downloadCsvTemplate('ges_import_template.csv', $headers, $sample);
        }

        return Excel::download(new StudentImportTemplate, 'ges_import_template.xlsx');
    }

    /**
     * Handle Excel import upload.
     */
    public function import(StoreStudentImportRequest $request)
    {
        $this->authorize('import_students');

        try {
            $user = auth('web')->user() ?? auth()->user();
            $schoolId = (int) ($user->school_id ?? 0);
            $userId = (int) ($user->id ?? 0);
            $file = $request->file('excel_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['xlsx', 'xls']) && ! extension_loaded('zip')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Excel (.xlsx/.xls) imports require the PHP zip extension, which is not enabled on this server. Please upload a CSV file instead.',
                    'done' => true,
                ], 422);
            }
            ['rows' => $rows, 'error' => $formatError] = $this->readImportFile($file, $ext, 'ges');
            if ($formatError) {
                return $formatError;
            }
            ImportStudentsJob::dispatchSync($rows, $schoolId, $userId);
            $result = Cache::get("import_{$schoolId}_{$userId}", []);

            // Keep the source file so successful imports can be re-downloaded
            $storedPath = $file->store("imports/students/{$schoolId}");

            ImportLog::create([
                'school_id' => $schoolId,
                'user_id' => $userId,
                'type' => 'ges',
                'filename' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'total_rows' => $result['total'] ?? count($rows),
                'saved_rows' => $result['saved'] ?? 0,
                'error_count' => count($result['errors'] ?? []),
                'status' => 'completed',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => count($rows).' rows processed.',
                'saved' => $result['saved'] ?? count($rows),
                'created' => $result['created'] ?? null,
                'updated' => $result['updated'] ?? null,
                'total' => $result['total'] ?? count($rows),
                'errors' => $result['errors'] ?? [],
                'done' => true,
            ]);
        } catch (\Throwable $e) {
            ImportLog::create([
                'school_id' => auth()->user()?->school_id ?? 0,
                'user_id' => auth()->id() ?? 0,
                'type' => 'ges',
                'filename' => $request->file('excel_file')?->getClientOriginalName(),
                'total_rows' => 0,
                'saved_rows' => 0,
                'error_count' => 1,
                'status' => 'failed',
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Import failed: '.$e->getMessage(),
                'done' => true,
            ], 422);
        }
    }

    /**
     * Serve a student's passport photo.
     * Checks private disk first, then local disk (legacy uploads).
     */
    public function photo(Student $student)
    {
        $this->authorize('viewAny', Student::class);

        if (! $student->passport_photo) {
            abort(404);
        }

        // Determine which disk the photo is actually on (private is current standard;
        // local was used by older uploads stored without an explicit disk)
        $path = null;
        foreach (['private', 'local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($student->passport_photo)) {
                $path = Storage::disk($diskName)->path($student->passport_photo);
                break;
            }
        }

        if (! $path) {
            abort(404);
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        return response()->file($path, ['Content-Type' => $mime]);
    }

    /**
     * View a student's admission profile.
     */
    public function show(Student $student)
    {
        $this->authorize('view', $student);

        $student->load([
            'class', 'stream', 'house.color',
            'guardians', 'healthRecord', 'documents.documentType',
            'downloads', 'subjects',
        ]);

        $documentTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->orderBy('name')->get();

        // Fresh query — one doc per type (keep approved over pending, latest over old)
        $uploadedDocs = Document::where('student_id', $student->id)
            ->orderByRaw("CASE status WHEN 'approved' THEN 1 WHEN 'pending' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('created_at')
            ->get()
            ->keyBy('document_type_id');

        $school = $student->school ?? current_school();
        $autoAssignHouses = ($school?->house_assignment_mode ?? 'automatic') === 'automatic';

        // For terminal students, load the departure audit entry and alumni record (if graduated)
        $departureLog = null;
        $alumniRecord = null;
        if (in_array($student->admission_status, AdmissionStatus::terminal(), true)) {
            $actionMap = [
                AdmissionStatus::Graduated->value => 'student.graduated',
                AdmissionStatus::Withdrawn->value => 'student.withdrawn',
                AdmissionStatus::Transferred->value => 'student.transferred',
            ];
            $action = $actionMap[$student->admission_status] ?? null;
            if ($action) {
                $departureLog = AuditLog::withoutGlobalScope('school')
                    ->where('model_type', Student::class)
                    ->where('model_id', $student->id)
                    ->where('action', $action)
                    ->latest()
                    ->first();
            }
            if ($student->admission_status === AdmissionStatus::Graduated->value) {
                $alumniRecord = Alumni::where('student_id', $student->id)->first();
            }
        }

        $clearance = app(\App\Services\LibraryClearanceService::class);
        $libraryOwed = ($owed = $clearance->outstanding([$student->id])->get($student->id)) ? $clearance->summary($owed) : null;
        $libraryClearanceRequired = $clearance->required();

        return view('admin.admission.show', compact(
            'student', 'documentTypes', 'uploadedDocs', 'autoAssignHouses', 'school',
            'departureLog', 'alumniRecord', 'libraryOwed', 'libraryClearanceRequired'
        ));
    }

    /**
     * Approve or reject a document.
     */
    public function reviewDocument(ReviewDocumentRequest $request, Document $document)
    {
        $this->authorize('approve_documents');

        $result = $this->admissionService->reviewDocument(
            $document,
            $request->validated('action'),
            $request->validated('rejection_note')
        );

        return back()->with('success', "Document {$request->validated('action')} successfully.");
    }

    /**
     * Manually set admission status.
     */
    public function updateStatus(Request $request, Student $student)
    {
        $this->authorize('admit_students');

        $request->validate(['status' => ['required', Rule::in(AdmissionStatus::values())]]);

        if ($request->status === AdmissionStatus::Admitted->value) {
            $this->admissionService->admitStudent($student);
            if ($request->expectsJson()) {
                return response()->json(['message' => "Student {$student->full_name} has been admitted successfully."]);
            }

            return back()->with('success', "Student {$student->full_name} has been admitted successfully.");
        }

        // Never allow downgrading from admitted via manual status change
        if ($student->admission_status === AdmissionStatus::Admitted->value && $request->status !== AdmissionStatus::Admitted->value) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Cannot change status of an admitted student.'], 422);
            }

            return back()->withErrors(['status' => 'Cannot change status of an admitted student.']);
        }
        $student->update(['admission_status' => $request->status]);
        $this->auditService->log('student.status_changed', $student, null, [
            'admission_status' => $request->status,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Status updated.']);
        }

        return back()->with('success', 'Status updated.');
    }

    /**
     * Upload admission letter for a student.
     */
    public function uploadAdmissionLetter(Request $request, Student $student)
    {
        $this->authorize('manage_documents');

        $request->validate([
            'letter' => 'required|file|mimes:pdf|max:10240',
        ]);

        $path = $request->file('letter')->store(
            "students/{$student->school_id}/{$student->id}/letters",
            'private'
        );

        StudentDownload::updateOrCreate(
            ['student_id' => $student->id, 'download_type' => 'admission_letter'],
            [
                'school_id' => $student->school_id,
                'file_path' => $path,
                'is_visible' => $student->admission_status === AdmissionStatus::Admitted->value,
                'uploaded_by' => auth()->id(),
                'uploaded_at' => now(),
            ]
        );

        $this->auditService->log('admission_letter.uploaded', $student);

        return back()->with('success', 'Admission letter uploaded.');
    }

    /**
     * Generate personal record PDF for a student (admin side).
     */
    public function generatePersonalRecord(Student $student)
    {
        $this->authorize('view_students');

        $student->load(['class', 'stream', 'house', 'guardians', 'healthRecord', 'academicYear', 'school', 'subjects']);
        $school = $student->school;

        $pdf = Pdf::loadView(
            'student.personal-record-pdf',
            compact('student', 'school')
        )->setPaper('A4', 'portrait');

        $filename = 'Personal_Record_'.str_replace([' ', '/'], '_', strtoupper($student->full_name)).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Generate admission letter PDF dynamically.
     */
    public function generateAdmissionLetter(Student $student)
    {
        $this->authorize('view_students');

        $student->load(['class', 'stream', 'house', 'guardians', 'healthRecord', 'academicYear', 'school', 'subjects', 'program']);
        $school = $student->school;
        $academicYear = $student->academicYear?->name ?? date('Y').'/'.(date('Y') + 1);
        $admittedAt = $student->admitted_at ?? now();
        $abbr = StudentIdService::schoolAbbreviation($school->name ?? '');
        $ref = $abbr.'/AD'.$student->id.'/'.$admittedAt->format('m').'/'.$admittedAt->format('y');

        $tpl = AdmissionLetterService::resolveTemplate($school->id);
        $renderedBody = AdmissionLetterService::render($tpl['body'], $student, $school, $academicYear, $ref);

        $pdf = Pdf::loadView(
            'admin.admission.admission-letter-pdf',
            compact('student', 'school', 'academicYear', 'ref') + [
                'salutation' => $tpl['salutation'],
                'renderedBody' => $renderedBody,
                'closing' => $tpl['closing'],
                'showBorder' => $tpl['show_border'] ?? true,
            ]
        )->setPaper('A4', 'portrait');

        $filename = 'admission_letter_'.str_replace([' ', '/'], '_', strtoupper($student->full_name)).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Manage school prospectus files.
     */
    public function uploadProspectus(Request $request)
    {
        $this->authorize('manage_settings');

        $request->validate([
            'boarding_type' => 'required|in:day,boarding',
            'gender' => 'required|in:male,female',
            'prospectus' => 'required|file|mimes:pdf|max:10240',
        ]);

        $schoolId = auth('web')->user()?->school_id ?? auth()->user()?->school_id;
        $label = ucfirst($request->boarding_type).' '.ucfirst($request->gender);

        $path = $request->file('prospectus')->store(
            "prospectus/{$schoolId}",
            'private'
        );

        $genderId = Gender::idFrom($request->gender);

        // Bypass HasSchoolTenant global scope to avoid double school_id in WHERE
        SchoolProspectus::withoutGlobalScope('school')->updateOrCreate(
            [
                'school_id' => $schoolId,
                'boarding_type' => $request->boarding_type,
                'gender_id' => $genderId,
            ],
            [
                'school_id' => $schoolId,
                'gender' => $request->gender,
                'file_path' => $path,
                'uploaded_by' => auth()->id(),
                'uploaded_at' => now(),
            ]
        );

        try {
            $this->auditService->log('prospectus.uploaded', null, null, ['label' => $label]);
        } catch (\Throwable) {
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => "{$label} prospectus uploaded successfully."]);
        }

        return back()->with('success', $label.' prospectus uploaded successfully.');
    }

    /**
     * Serve a document via signed URL.
     */
    public function serveDocument(Document $document)
    {
        $this->authorize('view', $document);

        abort_unless(Storage::exists($document->file_path), 404, 'This document file is missing.');
        $this->auditService->log('document.viewed', $document);

        // Local disks cannot sign temporary URLs: stream the file (opens inline in the browser).
        return Storage::response($document->file_path);
    }

    /** Protocol import page is same as GES import page, just different form action **/
    public function importProtocol(Request $request)
    {
        $this->authorize('import_students');
        $request->validate(['excel_file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        try {
            $user = auth('web')->user() ?? auth()->user();
            $schoolId = (int) ($user->school_id ?? 0);
            $userId = (int) ($user->id ?? 0);
            $file = $request->file('excel_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['xlsx', 'xls']) && ! extension_loaded('zip')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Excel (.xlsx/.xls) imports require the PHP zip extension, which is not enabled on this server. Please upload a CSV file instead.',
                    'done' => true,
                ], 422);
            }
            ['rows' => $rows, 'error' => $formatError] = $this->readImportFile($file, $ext, 'protocol');
            if ($formatError) {
                return $formatError;
            }
            ProtocolImportJob::dispatchSync($rows, $schoolId, $userId);
            $result = Cache::get("protocol_import_{$schoolId}_{$userId}", []);

            // Keep the source file so successful imports can be re-downloaded
            $storedPath = $file->store("imports/students/{$schoolId}");

            ImportLog::create([
                'school_id' => $schoolId,
                'user_id' => $userId,
                'type' => 'protocol',
                'filename' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'total_rows' => $result['total'] ?? count($rows),
                'saved_rows' => $result['saved'] ?? 0,
                'error_count' => count($result['errors'] ?? []),
                'status' => 'completed',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => count($rows).' protocol students processed.',
                'saved' => $result['saved'] ?? count($rows),
                'total' => $result['total'] ?? count($rows),
                'errors' => $result['errors'] ?? [],
                'done' => true,
            ]);
        } catch (\Throwable $e) {
            ImportLog::create([
                'school_id' => auth()->user()?->school_id ?? 0,
                'user_id' => auth()->id() ?? 0,
                'type' => 'protocol',
                'filename' => $request->file('excel_file')?->getClientOriginalName(),
                'total_rows' => 0,
                'saved_rows' => 0,
                'error_count' => 1,
                'status' => 'failed',
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Import failed: '.$e->getMessage(),
                'done' => true,
            ], 422);
        }
    }

    public function protocolTemplate(Request $request)
    {
        $this->authorize('import_students');
        $schoolName = current_school()?->name ?? '';
        $yearName = '';
        if ($yearId = $request->integer('academic_year_id')) {
            $yearName = AcademicYear::find($yearId)?->name ?? '';
        }

        return Excel::download(
            new ProtocolImportTemplate($schoolName, $yearName),
            'protocol_import_template.xlsx'
        );
    }

    public function importFull(Request $request)
    {
        $this->authorize('import_students');
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'academic_year_id' => 'nullable|integer',
        ]);

        try {
            $user = auth('web')->user() ?? auth()->user();
            $schoolId = (int) ($user->school_id ?? 0);
            $userId = (int) ($user->id ?? 0);
            $academicYearId = $request->integer('academic_year_id') ?: null;
            $file = $request->file('excel_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['xlsx', 'xls']) && ! extension_loaded('zip')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Excel (.xlsx/.xls) imports require the PHP zip extension, which is not enabled on this server. Please upload a CSV file instead.',
                    'done' => true,
                ], 422);
            }
            ['rows' => $rows, 'error' => $formatError] = $this->readImportFile($file, $ext, 'full');
            if ($formatError) {
                return $formatError;
            }
            FullStudentImportJob::dispatchSync($rows, $schoolId, $userId, $academicYearId);
            $result = Cache::get("full_import_{$schoolId}_{$userId}", []);

            // Keep the source file so successful imports can be re-downloaded
            $storedPath = $file->store("imports/students/{$schoolId}");

            ImportLog::create([
                'school_id' => $schoolId,
                'user_id' => $userId,
                'type' => 'full',
                'filename' => $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'total_rows' => $result['total'] ?? count($rows),
                'saved_rows' => $result['saved'] ?? 0,
                'error_count' => count($result['errors'] ?? []),
                'status' => 'completed',
            ]);

            return response()->json([
                'status' => 'success',
                'message' => count($rows).' students processed.',
                'saved' => $result['saved'] ?? count($rows),
                'total' => $result['total'] ?? count($rows),
                'errors' => $result['errors'] ?? [],
                'done' => true,
            ]);
        } catch (\Throwable $e) {
            ImportLog::create([
                'school_id' => auth()->user()?->school_id ?? 0,
                'user_id' => auth()->id() ?? 0,
                'type' => 'full',
                'filename' => $request->file('excel_file')?->getClientOriginalName(),
                'total_rows' => 0,
                'saved_rows' => 0,
                'error_count' => 1,
                'status' => 'failed',
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Import failed: '.$e->getMessage(),
                'done' => true,
            ], 422);
        }
    }

    public function fullTemplate(Request $request)
    {
        $this->authorize('import_students');
        $schoolName = current_school()?->name ?? '';
        $yearName = '';
        if ($yearId = $request->integer('academic_year_id')) {
            $yearName = AcademicYear::find($yearId)?->name ?? '';
        }

        return Excel::download(
            new FullStudentImportTemplate($schoolName, $yearName),
            'full_student_import_template.xlsx'
        );
    }

    /**
     * Re-download the source file of a successful import.
     * Failed imports never store a file_path, so they are not downloadable.
     */
    public function downloadImportFile(ImportLog $log)
    {
        $this->authorize('import_students');

        abort_unless($log->school_id === (int) (auth()->user()->school_id ?? 0), 404);
        abort_unless($log->status === 'completed' && $log->file_path, 404);
        abort_unless(Storage::exists($log->file_path), 404);

        return Storage::download($log->file_path, $log->filename ?? basename($log->file_path));
    }

    public function importProgress(Request $request)
    {
        $type = $request->get('type', 'ges'); // ges | protocol | full
        $prefix = match ($type) {
            'protocol' => 'protocol_import',
            'full' => 'full_import',
            default => 'import',
        };
        $cacheKey = $prefix.'_'.auth()->user()->school_id.'_'.auth()->id();
        $progress = Cache::get($cacheKey, [
            'total' => 0, 'saved' => 0, 'errors' => [], 'progress' => 0, 'done' => false,
        ]);

        return response()->json($progress);
    }

    public function importCheckDuplicates(Request $request): JsonResponse
    {
        $this->authorize('import_students');
        $schoolId = auth()->user()?->school_id;
        $indexNumbers = array_filter(array_map('trim', (array) $request->input('index_numbers', [])));

        if (empty($indexNumbers)) {
            return response()->json(['duplicates' => []]);
        }

        // Build stripped variants (no leading zeros) to match old records imported
        // before the leading-zero padding fix, e.g. "000111005225" -> "111005225"
        $stripped = array_map(fn ($n) => ltrim($n, '0') ?: $n, $indexNumbers);
        $strippedToOrig = array_combine($stripped, $indexNumbers);
        $allVariants = array_unique(array_merge($indexNumbers, $stripped));

        $found = DB::table('students')
            ->where('school_id', $schoolId)
            ->whereIn('index_number', $allVariants)
            ->pluck('index_number')
            ->all();

        // Return values in the same format the client sent so JS isDuplicate() matches
        $duplicates = [];
        foreach ($found as $dbVal) {
            if (in_array($dbVal, $indexNumbers)) {
                $duplicates[] = $dbVal;
            } else {
                $dbStripped = ltrim($dbVal, '0') ?: $dbVal;
                if (isset($strippedToOrig[$dbStripped])) {
                    $duplicates[] = $strippedToOrig[$dbStripped];
                }
            }
        }

        return response()->json(['duplicates' => array_values(array_unique($duplicates))]);
    }

    /**
     * Scan rows from Excel::toArray() to find the real header row (the one
     * that contains 'index_number' as a cell VALUE), then re-key every
     * subsequent row using those column names.
     *
     * This handles the styled banner format used by ProtocolImportTemplate
     * and FullStudentImportTemplate where the first 2–4 rows are decorative
     * (school name, subtitle, optional spacer) and WithHeadingRow would
     * consume the school-name row as column keys instead of the real headers.
     *
     * For plain CSV / old-style Excel without a banner, no 'index_number'
     * value is found, so the rows are returned unchanged.
     */
    /**
     * Scan every row's cell values (not keys — WithHeadingRow may have already
     * mis-keyed rows if row 1 was a banner, not a real header) for a cell that
     * unambiguously identifies the real header row. Covers our styled templates
     * ('index_number') and school enrolment files ('index number').
     * Returns [rowIndex, headerColumnValues] or [null, []] if none found.
     */
    private function locateHeaderRow(array $rawRows): array
    {
        static $INDEX_MARKERS = [
            'index_number', 'index number', 'index no', 'index no.',
        ];

        foreach ($rawRows as $i => $row) {
            $values = array_values((array) $row);
            foreach ($values as $cell) {
                if (is_string($cell) && in_array(strtolower(trim($cell)), $INDEX_MARKERS, true)) {
                    return [$i, $values];
                }
            }
        }

        return [null, []];
    }

    /**
     * Identify which import template a file's header row actually matches,
     * based on column names that are unique to one template. Returns null
     * when the header can't be confidently classified (never blocks in that
     * case — only rejects when we're sure it's a *different* known format).
     */
    private function detectImportFormat(array $rawRows): ?string
    {
        [, $headerCols] = $this->locateHeaderRow($rawRows);
        if (empty($headerCols)) {
            return null;
        }

        $norm = array_map(fn ($c) => strtolower(trim((string) $c)), $headerCols);

        if (in_array('placed program', $norm, true) || in_array('placed residence type', $norm, true)) {
            return 'ges';
        }
        if (in_array('day/boarding', $norm, true)) {
            return 'protocol';
        }
        if (in_array('guardian_name', $norm, true) || in_array('admission_status', $norm, true) || in_array('enrollment_code', $norm, true)) {
            return 'full';
        }

        return null;
    }

    /**
     * Read an uploaded import file and validate it matches the expected template.
     * Returns ['rows' => array, 'error' => null] on success, or
     * ['rows' => null, 'error' => JsonResponse] if the file looks like a
     * different (but recognisable) import type than the one selected.
     */
    private function readImportFile(UploadedFile $file, string $ext, string $expectedType): array
    {
        $rawRows = ($ext === 'csv')
            ? $this->parseCsv($file->getRealPath())
            : Excel::toArray(new RawGridImport, $file)[0];

        $detected = $this->detectImportFormat($rawRows);
        if ($detected !== null && $detected !== $expectedType) {
            $labels = ['ges' => 'GES / CSSPS', 'protocol' => 'Protocol List', 'full' => 'Full Migration'];

            return [
                'rows' => null,
                'error' => response()->json([
                    'status' => 'error',
                    'message' => "This file looks like a {$labels[$detected]} file, not {$labels[$expectedType]}. "
                               ."Switch the import type to \"{$labels[$detected]}\" and try again.",
                    'done' => true,
                ], 422),
            ];
        }

        return ['rows' => $this->normalizeImportRows($rawRows), 'error' => null];
    }

    private function normalizeImportRows(array $rawRows): array
    {
        [$headerIdx, $headerCols] = $this->locateHeaderRow($rawRows);

        // No header row found — return as-is (already keyed correctly, e.g. old-style CSV)
        if ($headerIdx === null) {
            return $rawRows;
        }

        $normalized = [];
        foreach (array_slice($rawRows, $headerIdx + 1) as $row) {
            $values = array_values((array) $row);
            $assoc = [];
            foreach ($headerCols as $k => $key) {
                $col = strtolower(trim((string) $key));
                $assoc[$col] = $values[$k] ?? null;
            }
            // Skip blank rows — check both 'index_number' (our template) and
            // 'index number' (space variant from school enrolment files).
            $idxVal = trim((string) ($assoc['index_number'] ?? $assoc['index number'] ?? ''));
            if ($idxVal === '') {
                continue;
            }
            $normalized[] = $assoc;
        }

        return $normalized;
    }

    private function parseCsv(string $path): array
    {
        $rows = [];
        if (($fh = fopen($path, 'r')) === false) {
            return $rows;
        }
        while (($row = fgetcsv($fh)) !== false) {
            $rows[] = array_map(function ($val) {
                if ($val === null) {
                    return '';
                }
                // Convert to UTF-8 if not already valid UTF-8
                if (! mb_check_encoding($val, 'UTF-8')) {
                    $val = mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
                }

                return $val;
            }, $row);
        }
        fclose($fh);

        return $rows;
    }

    private function downloadCsvTemplate(string $filename, array $headers, array $sample): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $sample);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Generate a transfer certificate PDF for a transferred student.
     */
    public function generateTransferCertificate(Student $student)
    {
        $this->authorize('view_students');

        $student->load(['class', 'stream', 'program', 'academicYear', 'school']);
        $school = $student->school ?? current_school();

        $transferLog = AuditLog::withoutGlobalScope('school')
            ->where('model_type', Student::class)
            ->where('model_id', $student->id)
            ->where('action', 'student.transferred')
            ->latest()
            ->first();

        $transferData = $transferLog?->new_values ?? [];

        $abbr = StudentIdService::schoolAbbreviation($school->name ?? '');
        $certNum = $transferData['certificate_number'] ?? ($abbr.'/TC/'.$student->id.'/'.date('y'));
        $effectiveDate = isset($transferData['effective_date'])
            ? Carbon::parse($transferData['effective_date'])->format('F d, Y')
            : now()->format('F d, Y');

        $pdf = Pdf::loadView(
            'admin.admission.transfer-certificate-pdf',
            compact('student', 'school', 'transferData', 'certNum', 'effectiveDate')
        )->setPaper('A4', 'portrait');

        $filename = 'Transfer_Certificate_'.str_replace([' ', '/'], '_', strtoupper($student->full_name)).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Individually graduate, withdraw, or transfer a single student.
     * All three actions deactivate the student and close their open enrolment.
     */
    public function deactivateStudent(Request $request, Student $student)
    {
        $this->authorize('deactivate_students');

        $request->validate([
            'type' => 'required|in:graduate,withdraw,transfer',
            'graduation_year' => 'nullable|integer|min:1980|max:'.(date('Y') + 1),
            'reason' => 'nullable|string|max:500',
            'destination_school' => 'nullable|string|max:200',
            'certificate_number' => 'nullable|string|max:100',
            'effective_date' => 'nullable|date',
        ]);

        if (in_array($student->admission_status, AdmissionStatus::terminal(), true)) {
            return back()->withErrors(['type' => "This student is already {$student->admission_status}."]);
        }

        // Library clearance: books still out or fines unpaid.
        $clearance = app(\App\Services\LibraryClearanceService::class);
        $owed = $clearance->outstanding([$student->id])->get($student->id);
        $owedText = $owed ? $clearance->summary($owed) : null;
        if ($owedText && $clearance->required()) {
            return back()->withErrors(['type' => "Library clearance needed: {$student->full_name} has {$owedText}. Clear it at Library › Clearance first (or turn off the clearance rule in Library settings)."]);
        }

        $student->load('program');

        DB::transaction(function () use ($request, $student) {
            match ($request->type) {
                'graduate' => $this->executeGraduate($request, $student),
                'withdraw' => $this->executeWithdraw($request, $student),
                'transfer' => $this->executeTransfer($request, $student),
            };
        });

        $labels = ['graduate' => 'graduated', 'withdraw' => 'withdrawn', 'transfer' => 'transferred'];

        return redirect()
            ->route('admin.admission.show', $student)
            ->with('success', "{$student->full_name} has been {$labels[$request->type]}.".($owedText ? " Note: the library still shows {$owedText}." : ''));
    }

    private function executeGraduate(Request $request, Student $student): void
    {
        $gradYear = $request->integer('graduation_year') ?: (int) date('Y');

        $student->update([
            'admission_status' => AdmissionStatus::Graduated->value,
            'is_active' => false,
        ]);

        $this->enrolment->graduateAll([$student->id]);

        // Every graduate becomes an alumnus automatically (record + portal account).
        $this->alumni->createFromGraduation($student, $gradYear);

        $this->auditService->log('student.graduated', $student, null, [
            'graduation_year' => $gradYear,
            'alumni_created' => true,
        ]);
    }

    private function executeWithdraw(Request $request, Student $student): void
    {
        $student->update([
            'admission_status' => AdmissionStatus::Withdrawn->value,
            'is_active' => false,
        ]);

        $this->enrolment->close($student->id, 'withdrawn');

        $this->auditService->log('student.withdrawn', $student, null, [
            'reason' => $request->reason,
            'effective_date' => $request->effective_date,
        ]);
    }

    private function executeTransfer(Request $request, Student $student): void
    {
        $student->update([
            'admission_status' => AdmissionStatus::Transferred->value,
            'is_active' => false,
        ]);

        $this->enrolment->close($student->id, 'transferred');

        $this->auditService->log('student.transferred', $student, null, [
            'destination_school' => $request->destination_school,
            'certificate_number' => $request->certificate_number,
            'effective_date' => $request->effective_date,
        ]);
    }
}
