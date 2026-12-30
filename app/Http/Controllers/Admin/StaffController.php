<?php

namespace App\Http\Controllers\Admin;

use App\Exports\StaffImportTemplate;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CoordinatorSubject;
use App\Models\Department;
use App\Models\House;
use App\Models\ImportLog;
use App\Models\LeaveType;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffSubject;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StaffImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('view_staff');

        $query = Staff::with(['user', 'class', 'house', 'department'])
            ->when($request->search, fn ($q) => $q->where('full_name', 'like', "%{$request->search}%")
                ->orWhere('staff_number', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%"))
            ->when($request->employment_type, fn ($q) => $q->where('employment_type', $request->employment_type))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->department_id, fn ($q) => $q->where('department_id', $request->department_id))
            ->orderBy('full_name');

        $staff = $query->paginate(config('school-erp.pagination', 20))->withQueryString();
        $counts = Staff::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $typeCounts = Staff::selectRaw('employment_type, COUNT(*) as count')->groupBy('employment_type')->pluck('count', 'employment_type');

        return view('admin.staff.index', compact('staff', 'counts', 'departments', 'typeCounts'));
    }

    public function create()
    {
        $this->authorize('manage_staff');
        $classes = SchoolClass::where('is_active', true)->with('classSubjects')->orderBy('name')->get();
        $houses = House::where('is_closed', false)->orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $roles = Role::whereNotIn('name', ['super_admin', 'student', 'parent_guardian'])->orderBy('name')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $activeYear = AcademicYear::current();
        $existingAssignments = collect();
        $existingCoordSubjects = collect();

        return view('admin.staff.create', compact('classes', 'houses', 'departments', 'roles', 'subjects', 'activeYear', 'existingAssignments', 'existingCoordSubjects'));
    }

    public function store(Request $request)
    {
        $this->authorize('manage_staff');

        $data = $request->validate([
            'staff_number' => [
                'required', 'string', 'max:50',
                Rule::unique('staff', 'staff_number')
                    ->where('school_id', auth()->user()->school_id)
                    ->whereNull('deleted_at'),
            ],
            'full_name' => 'required|string|max:200',
            'gender' => 'required|in:male,female,other',
            'date_of_birth' => 'nullable|date|before:today',
            'phone_number' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber],
            'email' => 'nullable|email|max:255|unique:users,email',
            'employment_type' => 'required|in:teaching,non-teaching',
            'department_id' => 'nullable|exists:departments,id',
            'specialization' => 'nullable|string|max:150',
            'joining_date' => 'nullable|date',
            'address' => 'nullable|string',
            'ghana_card_number' => 'nullable|string|max:20',
            'emergency_contact_phone' => ['nullable', 'string', 'max:40', new \App\Rules\OnePhoneNumber],
            'class_id' => 'nullable|exists:classes,id',
            'house_id' => 'nullable|exists:houses,id',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'assignments' => 'nullable|array',
            'assignments.*.subject_id' => 'required|exists:subjects,id',
            'assignments.*.class_id' => 'required|exists:classes,id',
            'coord_subjects' => 'nullable|array',
            'coord_subjects.*' => 'exists:subjects,id',
        ]);

        $data['phone_number'] = \App\Support\PhoneNumber::forStorage($data['phone_number']);
        if (! empty($data['emergency_contact_phone'])) {
            $data['emergency_contact_phone'] = \App\Support\PhoneNumber::forStorage($data['emergency_contact_phone']);
        }

        $generatedPassword = null;

        DB::transaction(function () use ($data, $request, &$generatedPassword) {
            $schoolId = auth()->user()->school_id;

            unset($data['photo']); // start clean; set only if a photo is actually provided

            if ($request->hasFile('photo')) {
                $data['photo'] = $request->file('photo')->store("staff/{$schoolId}/photos", 'private');
            } elseif ($request->filled('photo_b64')) {
                $data['photo'] = $this->saveBase64Photo($request->input('photo_b64'), $schoolId);
            }

            $roles = $data['roles'] ?? [];
            $assignments = $data['assignments'] ?? [];
            $coordSubjects = $data['coord_subjects'] ?? [];
            unset($data['roles'], $data['assignments'], $data['coord_subjects']);

            // Guarantee school_id and default status are set
            $data['school_id'] = $schoolId;
            $data['status'] = $data['status'] ?? 'active';

            // Create user account (always with default password)
            if (! empty($data['email'])) {
                $generatedPassword = 'password@123';
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone_number'],
                    'school_id' => $schoolId,
                    'password' => Hash::make($generatedPassword),
                    'username' => Str::slug($data['full_name'].'_'.$data['staff_number']),
                    'is_active' => true,
                    'force_password_change' => true,
                ]);
                if (! empty($roles)) {
                    $user->syncRoles($roles);
                }
                $data['user_id'] = $user->id;
            }

            $staff = Staff::create($data);

            // Sync teaching assignments and coordinated subjects for active year
            $this->syncAssignments($staff, $assignments, $schoolId);
            $this->syncCoordinatorSubjects($staff, $coordSubjects, $schoolId);

            $this->audit->log('staff.created', $staff);
        });

        $msg = 'Staff member added successfully.';
        if ($generatedPassword) {
            $msg .= ' Default password: password@123 (user will be prompted to change on first login).';
        }

        return redirect()->route('admin.staff.index')->with('success', $msg);
    }

    public function importPage()
    {
        $this->authorize('manage_staff');

        $recentImports = ImportLog::where('school_id', auth()->user()->school_id)
            ->where('type', 'staff')
            ->with('user')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.staff.import', compact('recentImports'));
    }

    public function importTemplate()
    {
        $this->authorize('manage_staff');

        return Excel::download(
            new StaffImportTemplate,
            'staff_import_template.xlsx'
        );
    }

    public function import(Request $request, StaffImportService $importer)
    {
        $this->authorize('manage_staff');

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'duplicates' => 'required|in:skip,update',
            'dry_run' => 'nullable|boolean',
        ]);

        $dryRun = $request->boolean('dry_run');
        $result = $importer->import($request->file('file'), $request->duplicates, $dryRun);

        if (! $dryRun && ($result['created'] + $result['updated']) > 0) {
            $this->audit->log('staff.imported', null, [], [
                'created' => $result['created'],
                'updated' => $result['updated'],
                'errors' => count($result['errors']),
            ]);
        }

        return back()->with('import_result', array_merge($result, ['dry_run' => $dryRun]));
    }

    public function show(Staff $staff)
    {
        $this->authorize('view_staff');
        $staff->load(['user.roles', 'class', 'house', 'department', 'subjects.subject', 'subjects.class', 'subjects.academicYear', 'coordinatedSubjects.subject', 'leaveApplications.leaveType']);
        $leaveTypes = LeaveType::where('is_active', true)->orderBy('name')->get();

        return view('admin.staff.show', compact('staff', 'leaveTypes'));
    }

    public function edit(Staff $staff)
    {
        $this->authorize('manage_staff');
        $classes = SchoolClass::where('is_active', true)->with('classSubjects')->orderBy('name')->get();
        $houses = House::where('is_closed', false)->orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $roles = Role::whereNotIn('name', ['super_admin', 'student', 'parent_guardian'])->orderBy('name')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $activeYear = AcademicYear::current();
        $existingAssignments = StaffSubject::where('staff_id', $staff->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->with(['subject', 'class'])
            ->get();
        $existingCoordSubjects = CoordinatorSubject::withoutGlobalScope('school')
            ->where('staff_id', $staff->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->pluck('subject_id')
            ->values();

        return view('admin.staff.edit', compact('staff', 'classes', 'houses', 'departments', 'roles', 'subjects', 'activeYear', 'existingAssignments', 'existingCoordSubjects'));
    }

    public function update(Request $request, Staff $staff)
    {
        $this->authorize('manage_staff');

        $data = $request->validate([
            'staff_number' => [
                'required', 'string', 'max:50',
                Rule::unique('staff', 'staff_number')
                    ->where('school_id', $staff->school_id ?? auth()->user()->school_id)
                    ->whereNull('deleted_at')
                    ->ignore($staff->id),
            ],
            'full_name' => 'required|string|max:200',
            'gender' => 'required|in:male,female,other',
            'date_of_birth' => 'nullable|date|before:today',
            'phone_number' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber],
            'email' => 'nullable|email|max:255|unique:users,email,'.(optional($staff->user)->id ?? 'NULL').',id',
            'employment_type' => 'required|in:teaching,non-teaching',
            'department_id' => 'nullable|exists:departments,id',
            'specialization' => 'nullable|string|max:150',
            'joining_date' => 'nullable|date',
            'address' => 'nullable|string',
            'ghana_card_number' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'emergency_contact_phone' => ['nullable', 'string', 'max:40', new \App\Rules\OnePhoneNumber],
            'class_id' => 'nullable|exists:classes,id',
            'house_id' => 'nullable|exists:houses,id',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'assignments' => 'nullable|array',
            'assignments.*.subject_id' => 'required|exists:subjects,id',
            'assignments.*.class_id' => 'required|exists:classes,id',
            'coord_subjects' => 'nullable|array',
            'coord_subjects.*' => 'exists:subjects,id',
        ]);

        $roles = $data['roles'] ?? [];
        $assignments = $data['assignments'] ?? [];
        $coordSubjects = $data['coord_subjects'] ?? [];
        unset($data['roles'], $data['assignments'], $data['coord_subjects']);

        $data['phone_number'] = \App\Support\PhoneNumber::forStorage($data['phone_number']);
        if (! empty($data['emergency_contact_phone'])) {
            $data['emergency_contact_phone'] = \App\Support\PhoneNumber::forStorage($data['emergency_contact_phone']);
        }

        $old = $staff->only(['full_name', 'status', 'employment_type']);

        DB::transaction(function () use ($data, $request, $staff, $roles, $assignments, $coordSubjects, $old) {
            $schoolId = $staff->school_id ?? auth()->user()->school_id;

            // Backfill school_id if the record was ever saved without it
            $data['school_id'] = $schoolId;

            // Prevent validate()'s nullable file field from silently nulling the existing photo.
            // We only touch the photo column in the explicit branches below.
            unset($data['photo']);

            if ($request->hasFile('photo')) {
                if ($staff->photo) {
                    Storage::disk('private')->delete($staff->photo);
                }
                $data['photo'] = $request->file('photo')
                    ->store("staff/{$schoolId}/photos", 'private');
            } elseif ($request->filled('photo_b64')) {
                if ($staff->photo) {
                    Storage::disk('private')->delete($staff->photo);
                }
                $data['photo'] = $this->saveBase64Photo($request->input('photo_b64'), $schoolId);
            } elseif ($request->input('remove_photo') === '1' && $staff->photo) {
                Storage::disk('private')->delete($staff->photo);
                $data['photo'] = null;
            }

            $staff->update($data);

            // Handle user account: update existing or create new if email provided
            if ($staff->user) {
                $staff->user->update(['name' => $data['full_name']]);
                $staff->user->syncRoles($roles);
            } elseif (! empty($data['email'])) {
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone_number'],
                    'school_id' => $schoolId,
                    'password' => Hash::make('password@123'),
                    'username' => Str::slug($data['full_name'].'_'.$data['staff_number']),
                    'is_active' => true,
                    'force_password_change' => true,
                ]);
                if (! empty($roles)) {
                    $user->syncRoles($roles);
                }
                $staff->update(['user_id' => $user->id]);
            }

            $this->syncAssignments($staff, $assignments, $schoolId);
            $this->syncCoordinatorSubjects($staff, $coordSubjects, $schoolId);

            $this->audit->log(
                'staff.updated', $staff, $old,
                ($staff->fresh() ?? $staff)->only(['full_name', 'status', 'employment_type'])
            );
        });

        return redirect()->route('admin.staff.show', $staff)->with('success', 'Staff record updated.');
    }

    public function photo(Staff $staff)
    {
        $this->authorize('view_staff');
        if (! $staff->photo || ! Storage::disk('private')->exists($staff->photo)) {
            abort(404);
        }

        return response()->file(Storage::disk('private')->path($staff->photo));
    }

    public function toggleStatus(Staff $staff)
    {
        $this->authorize('manage_staff');
        $new = $staff->status === 'active' ? 'inactive' : 'active';
        $staff->update(['status' => $new]);
        $this->audit->log('staff.status_toggled', $staff, ['status' => $staff->getOriginal('status')], ['status' => $new]);

        return back()->with('success', "{$staff->full_name} marked as {$new}.");
    }

    public function export()
    {
        $this->authorize('view_staff');

        $staff = Staff::with(['department', 'class', 'house', 'user.roles'])
            ->orderBy('full_name')
            ->get();

        $headers = ['Staff No.', 'Full Name', 'Gender', 'Type', 'Department', 'Specialization',
            'Class', 'House', 'Status', 'Email', 'Phone', 'Joining Date', 'Roles'];

        $rows = $staff->map(fn ($s) => [
            $s->staff_number,
            $s->full_name,
            ucfirst($s->gender ?? ''),
            ucfirst(str_replace('-', ' ', $s->employment_type ?? '')),
            $s->department_name ?? '""',
            $s->specialization ?? '""',
            $s->class?->name ?? '""',
            $s->house?->name ?? '""',
            ucfirst($s->status ?? 'active'),
            $s->email ?? '""',
            $s->phone_number,
            $s->joining_date?->format('d/m/Y') ?? '""',
            $s->user?->roles->pluck('name')->map(fn ($r) => ucwords(str_replace('_', ' ', $r)))->join(', ') ?: '""',
        ]);

        $filename = 'staff-export-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function destroy(Staff $staff)
    {
        $this->authorize('manage_staff');
        $staff->delete();
        $this->audit->log('staff.deleted', $staff);

        return redirect()->route('admin.staff.index')->with('success', 'Staff member removed.');
    }

    // â"€â"€ TEACHING LOAD â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
    public function teachingLoad(Request $request)
    {
        $this->authorize('view_staff');

        $activeYear = AcademicYear::current();
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        $query = Staff::with(['user.roles', 'class', 'department'])
            ->where('employment_type', 'teaching')
            ->when($request->class_id, fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->department_id, fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->role, fn ($q) => $q->whereHas('user.roles', fn ($r) => $r->where('name', $request->role)))
            ->orderBy('full_name');

        $staff = $query->get();

        // Load teaching assignments for active year
        if ($activeYear) {
            $allAssignments = StaffSubject::where('academic_year_id', $activeYear->id)
                ->whereIn('staff_id', $staff->pluck('id'))
                ->with(['subject', 'class'])
                ->get()
                ->groupBy('staff_id');
        } else {
            $allAssignments = collect();
        }

        $teachingRoles = ['class_teacher', 'subject_teacher', 'subject_coordinator', 'hod'];

        return view('admin.staff.teaching-load', compact(
            'staff', 'activeYear', 'classes', 'departments', 'allAssignments', 'teachingRoles'
        ));
    }

    // â"€â"€ PRIVATE HELPERS â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€â"€
    private function saveBase64Photo(string $b64, int $schoolId): string
    {
        $commaPos = strpos($b64, ',');
        $binary = base64_decode($commaPos !== false ? substr($b64, $commaPos + 1) : $b64);
        $path = "staff/{$schoolId}/photos/".Str::uuid().'.jpg';
        Storage::disk('private')->put($path, $binary);

        return $path;
    }

    private function syncAssignments(Staff $staff, array $assignments, int $schoolId): void
    {
        $activeYear = AcademicYear::current();
        if (! $activeYear) {
            return;
        }

        // Bypass school scope on delete "" staff_id is unique enough to prevent cross-school deletion
        StaffSubject::withoutGlobalScope('school')
            ->where('staff_id', $staff->id)
            ->where('academic_year_id', $activeYear->id)
            ->delete();

        // Insert new assignments (deduplicate by subject+class)
        $seen = [];
        foreach ($assignments as $a) {
            $key = $a['subject_id'].'_'.$a['class_id'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            StaffSubject::create([
                'school_id' => $schoolId,
                'staff_id' => $staff->id,
                'subject_id' => $a['subject_id'],
                'class_id' => $a['class_id'],
                'academic_year_id' => $activeYear->id,
            ]);
        }
    }

    private function syncCoordinatorSubjects(Staff $staff, array $subjectIds, int $schoolId): void
    {
        $activeYear = AcademicYear::current();
        if (! $activeYear) {
            return;
        }

        // Remove existing for this year
        CoordinatorSubject::withoutGlobalScope('school')
            ->where('staff_id', $staff->id)
            ->where('academic_year_id', $activeYear->id)
            ->delete();

        // Insert deduplicated list
        foreach (array_unique($subjectIds) as $subjectId) {
            CoordinatorSubject::create([
                'school_id' => $schoolId,
                'staff_id' => $staff->id,
                'subject_id' => (int) $subjectId,
                'academic_year_id' => $activeYear->id,
            ]);
        }
    }
}
