<?php

namespace App\Services;

use App\Enums\AdmissionStatus;
use App\Events\StudentAdmitted;
use App\Events\StudentDocumentStatusChanged;
use App\Jobs\SendAdmissionNotificationJob;
use App\Jobs\SendParentWelcomeEmail;
use App\Models\AcademicYear;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Student;
use App\Models\StudentDownload;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdmissionService
{
    public function completeAdmissionForm(Student $student, array $data): Student
    {
        $step = $data['step'] ?? 1;
        unset($data['step']);

        if (isset($data['passport_photo']) && $data['passport_photo'] instanceof UploadedFile) {
            $data['passport_photo'] = $data['passport_photo']->store(
                "students/{$student->school_id}/{$student->id}/photos", 'private'
            );
        }

        $student->update($data);

        // Never downgrade an admitted student
        if ($student->admission_status !== AdmissionStatus::Admitted->value) {
            if ($student->admission_status === AdmissionStatus::Imported->value) {
                $student->update(['admission_status' => AdmissionStatus::FormPending->value]);
            }
            if ($step >= 4) {
                $student->update(['admission_status' => AdmissionStatus::FormCompleted->value]);
                SendAdmissionNotificationJob::dispatch($student->fresh(), 'submitted');
            }
        }

        return $student->fresh();
    }

    public function saveGuardians(Student $student, array $guardiansData): void
    {
        foreach ($guardiansData as $i => $gd) {
            $guardian = $student->guardians()->updateOrCreate(
                ['relationship_type' => $gd['relationship_type'], 'student_id' => $student->id],
                array_merge($gd, ['school_id' => $student->school_id])
            );

            if ($i === 0 && ! empty($gd['email'])) {
                // Only the first guardian gets an account; a removed one comes back.
                if ($old = User::onlyTrashed()->where('email', $gd['email'])->first()) { $old->restore(); $old->update(['is_active' => true]); }
                $password = Str::random(8);
                $user = User::firstOrCreate(
                    ['email' => $gd['email']],
                    [
                        'name' => $gd['full_name'],
                        'phone' => $gd['phone_number'],
                        'school_id' => $student->school_id,
                        'password' => Hash::make($password),
                        'is_active' => true,
                        'username' => 'parent_'.$student->index_number,
                    ]
                );
                $user->syncRoles(['parent_guardian']);
                $guardian->update(['user_id' => $user->id]);
                SendParentWelcomeEmail::dispatch($user, $student, $password)->onQueue('emails');
            }
        }
    }

    public function uploadDocument(Student $student, DocumentType $docType, UploadedFile $file): Document
    {
        $path = $file->store("students/{$student->school_id}/{$student->id}/documents", 'private');

        $doc = Document::updateOrCreate(
            ['student_id' => $student->id, 'document_type_id' => $docType->id],
            [
                'school_id' => $student->school_id,
                'file_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'pending',
                'uploaded_by' => auth('student_portal')->id(),
            ]
        );

        // Check if all mandatory docs uploaded
        $requiredTypes = DocumentType::where('school_id', $student->school_id)->where('is_required', true)->count();
        $uploaded = Document::where('student_id', $student->id)->count();
        if ($uploaded >= $requiredTypes
            && $student->admission_status === AdmissionStatus::FormCompleted->value
            && $student->admission_status !== AdmissionStatus::Admitted->value) {
            $student->update(['admission_status' => AdmissionStatus::DocumentsUploaded->value]);
        }

        return $doc;
    }

    public function reviewDocument(Document $document, string $action, ?string $rejectionNote = null): Document
    {
        $document->update([
            'status' => $action,
            'rejection_note' => $rejectionNote,
            'reviewed_by' => auth()->user()?->id,
            'reviewed_at' => now(),
        ]);

        event(new StudentDocumentStatusChanged($document, $action));

        return $document->fresh();
    }

    public function admitStudent(Student $student): Student
    {
        return DB::transaction(function () use ($student) {
            $password = Str::random(8);
            $activeYear = AcademicYear::current();

            $student->user->update(['password' => Hash::make($password), 'is_active' => true]);
            $student->update(['admission_status' => AdmissionStatus::Admitted->value, 'is_active' => true]);

            // Record the enrolment so this student appears on historical grade sheets
            // and report cards for the year they were admitted — even after promotion.
            if ($student->class_id && $activeYear?->id) {
                app(EnrolmentService::class)->sync(
                    $student->fresh(),
                    $student->class_id,
                    $student->stream_id,
                    $activeYear->id
                );
            }

            // House assignment — every student (day or boarding) belongs to a house
            $fresh = $student->fresh();
            $activeYearId = AcademicYear::current()?->id;
            if (! $fresh->house_id) {
                // Auto-assign to a house; HouseService handles current_count and,
                // for boarding students, the "pending" overflow flag if all houses are full/closed.
                app(HouseService::class)->autoAssign($fresh, $activeYearId);
            } else {
                // Pre-assigned house — just increment the counter
                $fresh->house->increment('current_count');
            }

            StudentDownload::where('student_id', $student->id)
                ->whereIn('download_type', ['prospectus', 'admission_letter'])
                ->update(['is_visible' => true]);

            event(new StudentAdmitted($student, $password));

            app(AuditService::class)->log('student.admitted', $student, null, [
                'admission_status' => AdmissionStatus::Admitted->value,
            ]);

            return $student->fresh();
        });
    }
}
