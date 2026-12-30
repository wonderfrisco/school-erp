<?php

namespace App\Http\Controllers\Student;

use App\Jobs\SendAdmissionNotificationJob;
use App\Mail\ParentAccountCreated;
use App\Models\AdmissionLog;
use App\Models\ClassSubject;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Guardian;
use App\Models\HealthRecord;
use App\Models\Program;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\EnrolmentService;
use App\Services\HouseService;
use App\Services\SmsService;
use App\Services\StudentIdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdmissionFormController extends BaseStudentPortalController
{
    protected array $studentRelations = ['school', 'class', 'stream', 'house', 'guardians', 'healthRecord'];

    public function show()
    {
        $student = $this->getStudent();

        if ($student->admission_status !== 'admitted') {
            if (! app(\App\Services\AdmissionFeeService::class)->isSettled($student)) {
                return redirect()->route('student.payment');
            }
        }

        $docTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_active', true)->orderBy('name')->get();
        $documents = Document::where('student_id', $student->id)->get()->keyBy('document_type_id');

        $activeYearId = DB::table('academic_years')
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->value('id');

        $classQuery = SchoolClass::where('school_id', $student->school_id)
            ->where('is_active', true)
            ->where('level', 'shs')
            ->where('level_number', 1)
            ->withCount(['students as students_count' => fn ($q) => $q
                ->where('is_active', true)
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId)),
            ])
            ->with(['classSubjects.subject', 'program']);

        if ($student->program_id) {
            // Filter by program_id FK — only classes assigned to this programme
            $classQuery->where('program_id', $student->program_id);
        } elseif ($student->program?->name) {
            // Fallback: match by program name for GES-imported students
            $programName = $student->program->name;
            if ($programName) {
                $matchedProgram = Program::where('school_id', $student->school_id)
                    ->whereRaw('LOWER(name) = ?', [strtolower(trim($programName))])
                    ->first();
                if ($matchedProgram) {
                    $classQuery->where('program_id', $matchedProgram->id);
                    // Also update student's program_id if missing
                    $student->updateQuietly(['program_id' => $matchedProgram->id]);
                    $student->refresh();
                }
            }
        }

        $classes = $classQuery->orderBy('name')->get()
            ->filter(fn ($cls) => ! $cls->capacity || $cls->students_count < $cls->capacity)
            ->values();

        $classSubjectsData = $classes->mapWithKeys(function ($cls) {
            $cs = $cls->classSubjects ?? collect();

            return [$cls->id => [
                'core' => $cs->where('subject_type', 'core')->sortBy('sort_order')->values()
                    ->map(fn ($r) => ['id' => $r->subject_id, 'name' => $r->subject?->name ?? ''])->values()->toArray(),
                'elective_mandatory' => $cs->where('subject_type', 'elective_mandatory')->sortBy('sort_order')->values()
                    ->map(fn ($r) => ['id' => $r->subject_id, 'name' => $r->subject?->name ?? ''])->values()->toArray(),
                'elective_group' => $cs->where('subject_type', 'elective_group')->groupBy('elective_group')
                    ->map(fn ($g) => $g->sortBy('sort_order')->values()
                        ->map(fn ($r) => ['id' => $r->subject_id, 'name' => $r->subject?->name ?? ''])->values()->toArray()
                    )->toArray(),
            ]];
        })->toArray();

        // Generate student ID if not yet assigned
        if (empty($student->student_id_number)) {
            try {
                StudentIdService::generateFor($student);
                $student->refresh();
            } catch (\Throwable $e) {
                Log::warning('Student ID generation failed: '.$e->getMessage());
            }
        }

        $autoAssignHouses = ($student->school?->house_assignment_mode ?? 'automatic') === 'automatic';

        return view('student.admission-form', compact('student', 'docTypes', 'documents', 'classes', 'autoAssignHouses', 'classSubjectsData'));
    }

    public function saveDetails(Request $request)
    {
        $student = $this->getStudent();

        // --- Validate documents first ---
        $docTypes = DocumentType::where('school_id', $student->school_id)
            ->where('is_mandatory', true)->get();
        $uploadedIds = Document::where('student_id', $student->id)
            ->where('status', '!=', 'rejected')
            ->pluck('document_type_id')->toArray();
        $missingDocs = $docTypes->filter(fn ($dt) => ! in_array($dt->id, $uploadedIds));
        if ($missingDocs->isNotEmpty()) {
            $names = $missingDocs->pluck('name')->implode(', ');

            return back()->withInput()->withErrors([
                'documents' => "Please upload all required documents before submitting: {$names}.",
            ]);
        }

        // --- Validate form ---
        $validated = $request->validate([
            'enrollment_code' => 'required|string|max:30',
            'ghana_card_number' => 'nullable|string|max:30',
            'place_of_birth' => 'required|string|max:100',
            'hometown' => 'required|string|max:100',
            'region' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:150',
            'nationality' => 'required|string|max:50',
            'religion' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'class_id' => 'required|exists:classes,id',
            'disabilities' => 'nullable|string|max:500',
            'medical_conditions' => 'nullable|string|max:500',
            'known_allergies' => 'nullable|string|max:500',
            'g1_name' => 'required|string|max:100',
            'g1_relationship' => 'required|string',
            'g1_phone' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber('Put the other parent’s number under Parent 2.')],
            'g1_email' => 'nullable|email|max:100',
            'g1_occupation' => 'required|string|max:100',
            'g1_hometown' => 'required|string|max:100',
            'g1_address' => 'required|string|max:255',
            'g2_name' => 'required|string|max:100',
            'g2_relationship' => 'required|string',
            'g2_phone' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber('Put the other parent’s number under Parent 1.')],
            'g2_email' => 'nullable|email|max:100',
            'g2_occupation' => 'required|string|max:100',
            'g2_hometown' => 'required|string|max:100',
            'g2_address' => 'required|string|max:255',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:'.(school_setting('photo_max_size_kb', 5120)),
            'photo_data' => 'nullable|string', // legacy base64 fallback
        ], [
            'place_of_birth.required' => 'Place of birth is required.',
            'hometown.required' => 'Home town is required.',
            'nationality.required' => 'Nationality is required.',
            'religion.required' => 'Religion is required.',
            'address.required' => 'Residential address is required.',
            'class_id.required' => 'Please select a class.',

            'g1_name.required' => 'Parent 1 full name is required.',
            'g1_relationship.required' => 'Parent 1 relationship is required.',
            'g1_phone.required' => 'Parent 1 phone number is required.',
            'g1_occupation.required' => 'Parent 1 occupation is required.',
            'g1_hometown.required' => 'Parent 1 home town is required.',
            'g1_address.required' => 'Parent 1 address is required.',
            'g2_name.required' => 'Parent 2 full name is required.',
            'g2_relationship.required' => 'Parent 2 relationship is required.',
            'g2_phone.required' => 'Parent 2 phone number is required.',
            'g2_occupation.required' => 'Parent 2 occupation is required.',
            'g2_hometown.required' => 'Parent 2 home town is required.',
            'g2_address.required' => 'Parent 2 address is required.',
        ]);

        $validated['g1_phone'] = \App\Support\PhoneNumber::forStorage($validated['g1_phone']);
        $validated['g2_phone'] = \App\Support\PhoneNumber::forStorage($validated['g2_phone']);

        // Same relationship check
        if ($validated['g1_relationship'] === $validated['g2_relationship']) {
            return back()->withInput()->withErrors([
                'g2_relationship' => 'Parent 1 and Parent 2 must not have the same relationship.',
            ]);
        }

        // Passport photo required
        if (! $request->hasFile('photo') && empty($validated['photo_data']) && empty($student->passport_photo)) {
            return back()->withInput()->withErrors([
                'photo' => 'A passport photograph is required.',
            ]);
        }

        DB::transaction(function () use ($student, $validated, $request) {

            // Save cropped photo if provided — multipart file is the primary path; base64 stays as a legacy fallback.
            if ($request->hasFile('photo')) {
                if ($student->passport_photo) {
                    Storage::disk('public')->delete($student->passport_photo);
                }
                $dir = "student-photos/{$student->school_id}";
                $filename = $dir.'/'.$student->id.'_'.time().'.jpg';
                Storage::disk('public')->makeDirectory($dir);
                Storage::disk('public')->putFileAs($dir, $request->file('photo'), basename($filename));
                $student->passport_photo = $filename;
            } elseif (! empty($validated['photo_data'])) {
                $photoData = $validated['photo_data'];
                if (str_contains($photoData, ',')) {
                    $photoData = explode(',', $photoData, 2)[1];
                }
                $decoded = base64_decode($photoData);
                if ($decoded && strlen($decoded) > 100) {
                    if ($student->passport_photo) {
                        Storage::disk('public')->delete($student->passport_photo);
                    }
                    $dir = "student-photos/{$student->school_id}";
                    $filename = $dir.'/'.$student->id.'_'.time().'.jpg';
                    Storage::disk('public')->makeDirectory($dir);
                    Storage::disk('public')->put($filename, $decoded);
                    $student->passport_photo = $filename;
                }
            }

            // Resolve active academic year
            $activeYearId = DB::table('academic_years')
                ->where('school_id', $student->school_id)
                ->where('is_active', true)
                ->value('id');

            // Auto-assign house if not already assigned
            $houseId = $student->house_id;
            if (! $houseId) {
                $assigned = app(HouseService::class)->autoAssign($student, $activeYearId);
                $houseId = $assigned?->id;
            }

            $student->update([
                'academic_year_id' => $activeYearId,
                'enrollment_code' => $validated['enrollment_code'] ?? null,
                'ghana_card_number' => $validated['ghana_card_number'] ?? null,
                'place_of_birth' => $validated['place_of_birth'],
                'hometown' => $validated['hometown'],
                'region' => $validated['region'] ?? null,
                'district' => $validated['district'] ?? null,
                'nationality' => $validated['nationality'],
                'religion' => $validated['religion'],
                'residential_address' => $validated['address'],
                'class_id' => $validated['class_id'],
                'house_id' => $houseId,
                'passport_photo' => $student->passport_photo,
                'admission_status' => (function () use ($student) {
                    $required = DocumentType::where('school_id', $student->school_id)->where('is_mandatory', true)->count();
                    $approved = Document::where('student_id', $student->id)->where('status', 'approved')->count();

                    return ($required > 0 && $approved >= $required) ? 'documents_uploaded' : 'form_completed';
                })(),
            ]);

            app(EnrolmentService::class)->sync(
                $student->fresh(),
                $validated['class_id'] ?? null,
                null,
                $activeYearId
            );

            HealthRecord::updateOrCreate(
                ['student_id' => $student->id],
                [
                    'school_id' => $student->school_id,
                    'disabilities' => $validated['disabilities'],
                    'medical_conditions' => $validated['medical_conditions'],
                    'known_conditions' => $validated['medical_conditions'],
                    'allergies' => $validated['known_allergies'],
                ]
            );

            $g1 = Guardian::updateOrCreate(
                ['student_id' => $student->id, 'priority' => 'primary'],
                [
                    'school_id' => $student->school_id,
                    'name' => $validated['g1_name'],
                    'relationship' => $validated['g1_relationship'],
                    'phone_number' => $validated['g1_phone'],
                    'email' => $validated['g1_email'] ?? null,
                    'occupation' => $validated['g1_occupation'],
                    'hometown' => $validated['g1_hometown'],
                    'address' => $validated['g1_address'],
                ]
            );

            Guardian::updateOrCreate(
                ['student_id' => $student->id, 'priority' => 'secondary'],
                [
                    'school_id' => $student->school_id,
                    'name' => $validated['g2_name'],
                    'relationship' => $validated['g2_relationship'],
                    'phone_number' => $validated['g2_phone'],
                    'email' => $validated['g2_email'] ?? null,
                    'occupation' => $validated['g2_occupation'],
                    'hometown' => $validated['g2_hometown'],
                    'address' => $validated['g2_address'],
                ]
            );

            // Create or retrieve parent portal account and send credentials
            if ($g1->email) {
                // A removed account (e.g. from when this person was a second guardian) comes back.
                if ($old = User::onlyTrashed()->where('email', $g1->email)->first()) { $old->restore(); $old->update(['is_active' => true]); }
                $isNewAccount = ! User::where('email', $g1->email)->exists();

                // Generate a new readable password
                $password = strtoupper(Str::random(3)).rand(100, 999).strtolower(Str::random(3));

                $parentUser = User::updateOrCreate(
                    ['email' => $g1->email],
                    [
                        'school_id' => $student->school_id,
                        'name' => $g1->name,
                        'password' => Hash::make($password),
                        'role' => 'parent',
                        'is_active' => true,
                    ]
                );
                $g1->update(['user_id' => $parentUser->id]);

                $school = $student->school ?? School::find($student->school_id);

                // Always send credentials email
                try {
                    Mail::to($g1->email)->send(new ParentAccountCreated(
                        $g1->name, $student->full_name, $g1->email, $password
                    ));
                    Log::info("Parent account email sent to [{$g1->email}]");
                } catch (\Throwable $e) {
                    Log::error('Parent account email failed: '.$e->getMessage());
                }

                // Always send credentials via SMS
                if ($g1->phone_number) {
                    try {
                        $action = $isNewAccount ? 'created' : 'updated';
                        $smsText = "Dear {$g1->name}, your parent portal account has been {$action}."
                            ." Student: {$student->full_name}."
                            ." Email: {$g1->email}"
                            ." Password: {$password}";
                        $smsSent = (new SmsService)->send($g1->phone_number, $smsText, $school);
                        Log::info("Parent account SMS to [{$g1->phone_number}]: ".($smsSent ? 'sent' : 'failed'));
                    } catch (\Throwable $e) {
                        Log::error('Parent account SMS failed: '.$e->getMessage());
                    }
                } else {
                    Log::warning("Parent 1 has no phone number — SMS skipped for student {$student->index_number}");
                }
            } else {
                Log::warning("Parent 1 has no email — account creation skipped for student {$student->index_number}");
            }
        });

        // Save student subjects
        // Always run this when a class is selected — attach all class subjects
        if (! empty($validated['class_id'])) {
            DB::table('student_subjects')->where('student_id', $student->id)->delete();

            $classSubjectMap = ClassSubject::where('class_id', $validated['class_id'])
                ->with('subject')
                ->get()
                ->keyBy('subject_id');

            // Group elective choices: submitted as elective_group_{group_name} = subject_id
            $groupChoices = collect($request->all())
                ->filter(fn ($v, $k) => str_starts_with($k, 'elective_group_') && is_numeric($v))
                ->values()
                ->map(fn ($v) => (int) $v)
                ->toArray();

            $subjectRows = [];
            $savedSubjects = [];

            // 1. Core and mandatory electives — auto-attach all
            foreach ($classSubjectMap as $subjectId => $cs) {
                if (in_array($cs->subject_type, ['core', 'elective_mandatory'])) {
                    $subjectRows[] = [
                        'student_id' => $student->id,
                        'subject_id' => (int) $subjectId,
                        'class_id' => $validated['class_id'],
                        'subject_type' => $cs->subject_type,
                        'elective_group' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $savedSubjects[] = (int) $subjectId;
                }
            }

            // 2. Group elective — only the student's chosen subject per group
            foreach ($groupChoices as $chosenId) {
                if (! in_array($chosenId, $savedSubjects) && $classSubjectMap->has($chosenId)) {
                    $cs = $classSubjectMap->get($chosenId);
                    $subjectRows[] = [
                        'student_id' => $student->id,
                        'subject_id' => $chosenId,
                        'class_id' => $validated['class_id'],
                        'subject_type' => 'elective_group',
                        'elective_group' => $cs?->elective_group,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    $savedSubjects[] = $chosenId;
                }
            }

            if (! empty($subjectRows)) {
                DB::table('student_subjects')->insertOrIgnore($subjectRows);
            }
        }

        // Auto-generate student ID if not yet assigned
        $student->refresh();
        if (! $student->enrollment_code) {
            StudentIdService::generateFor($student);
        }

        // Log admission event
        AdmissionLog::record($student, 'form_submitted',
            'Student submitted admission form and documents.', $student->user_id ?? null);

        // Send notifications (email + SMS + in-app)
        try {
            $student->load(['guardians', 'school']);
            SendAdmissionNotificationJob::dispatch($student, 'submitted');
        } catch (\Throwable $e) {
            Log::warning('Form submit notification failed: '.$e->getMessage());
        }

        return redirect()->route('student.dashboard')->with('form_submitted', true);
    }

    public function uploadDocument(Request $request)
    {
        $user = Auth::guard('student_portal')->user();
        if (! $user) {
            return back()->withErrors(['file' => 'Session expired.']);
        }
        try {
            $student = Student::where('user_id', $user->id)->firstOrFail();
            $request->validate([
                'file' => 'required|file|mimes:pdf|max:10240',
                'document_type_id' => 'required|exists:document_types,id',
            ]);
            $file = $request->file('file');
            $dir = "documents/{$student->school_id}/students/{$student->id}";
            Storage::disk('private')->makeDirectory($dir);
            $path = $file->store($dir, 'private');
            Document::updateOrCreate(
                ['student_id' => $student->id, 'document_type_id' => (int) $request->document_type_id],
                [
                    'school_id' => $student->school_id,
                    'file_path' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'status' => 'pending',
                    'rejection_note' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'uploaded_by' => $user->id,
                ]
            );

            // Update student status based on upload progress
            // NEVER downgrade an admitted student
            if ($student->admission_status !== 'admitted') {
                $totalRequired = DocumentType::where('school_id', $student->school_id)->where('is_mandatory', true)->count();
                $totalUploaded = Document::where('student_id', $student->id)->count();
                if ($student->admission_status === 'form_completed' && $totalUploaded >= $totalRequired && $totalRequired > 0) {
                    $student->update(['admission_status' => 'documents_uploaded']);
                    $student->refresh();
                }
            }

            // Return JSON for AJAX upload (no page reload)
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Document uploaded successfully.',
                    'uploaded_count' => $totalUploaded,
                    'total_count' => $totalRequired,
                    'doc' => [
                        'filename' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                        'status' => 'pending',
                    ],
                ]);
            }

            return back()->with('doc_success', 'Document uploaded successfully.');
        } catch (\Throwable $e) {
            Log::error('Doc upload failed', ['error' => $e->getMessage()]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['file' => 'Upload failed: '.$e->getMessage()]);
        }
    }
}
