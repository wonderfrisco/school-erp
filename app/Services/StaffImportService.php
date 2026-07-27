<?php

namespace App\Services;

use App\Imports\StaffImport;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\ImportLog;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffSubject;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Spatie\Permission\Models\Role;

class StaffImportService
{
    public const DEFAULT_PASSWORD = 'password@123';

    /**
     * Import staff rows from an uploaded spreadsheet.
     *
     * @param  string  $duplicates  'skip' or 'update' — what to do when a row matches existing staff
     * @param  bool  $dryRun  validate everything, write nothing
     * @return array{total:int, created:int, updated:int, skipped:int, errors:array<int,string>}
     */
    public function import(UploadedFile $file, string $duplicates = 'skip', bool $dryRun = false): array
    {
        $import = new StaffImport;
        Excel::import($import, $file);

        $schoolId = auth()->user()->school_id;
        $activeYear = AcademicYear::current();

        // Lookup maps (case-insensitive, one query each)
        $departments = Department::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id]);
        $subjects = Subject::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id]);
        $classes = SchoolClass::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower(trim($n)) => $id]);
        $roleNames = Role::where('guard_name', 'web')->pluck('name');

        $result = ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        $seenIds = [];

        foreach ($import->rows as $i => $row) {
            $rowNo = $i + 2; // 1-based + heading row
            $row = collect($row)->map(fn ($v) => is_string($v) ? trim($v) : $v);

            // Blank rows (Excel often pads them) — ignore silently
            if ($row->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }

            $result['total']++;
            $errors = [];

            // ── Validate & resolve ──────────────────────────────────────
            $staffId = trim((string) ($row['staff_id'] ?? '')) ?: null;
            if (! $staffId) {
                $errors[] = 'Staff ID is required';
            } elseif (isset($seenIds[$staffId])) {
                $errors[] = "Staff ID '{$staffId}' already used on row {$seenIds[$staffId]} of this file";
            } else {
                $seenIds[$staffId] = $rowNo;
            }

            $fullName = (string) ($row['full_name'] ?? '');
            if ($fullName === '') {
                $errors[] = 'Full Name is required';
            }

            $gender = mb_strtolower((string) ($row['gender'] ?? ''));
            if (! in_array($gender, ['male', 'female', 'other'])) {
                $errors[] = "Gender must be male, female or other (got '{$row['gender']}')";
            }

            $phone = $this->phoneString($row['phone_number'] ?? null);
            if (! $phone) {
                $errors[] = 'Phone Number is required';
            }

            $email = mb_strtolower((string) ($row['email'] ?? '')) ?: null;
            if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email '{$email}'";
            }

            $employmentType = str_replace(' ', '-', mb_strtolower((string) ($row['employment_type'] ?? ''))) ?: 'teaching';
            if (! in_array($employmentType, ['teaching', 'non-teaching'])) {
                $errors[] = "Employment Type must be teaching or non-teaching (got '{$row['employment_type']}')";
            }

            $departmentId = null;
            if (! empty($row['department'])) {
                $departmentId = $departments[mb_strtolower((string) $row['department'])] ?? null;
                if (! $departmentId) {
                    $errors[] = "Unknown department '{$row['department']}'";
                }
            }

            $role = (string) ($row['role'] ?? '') ?: null;
            if ($role && ! $roleNames->contains($role)) {
                $errors[] = "Unknown role '{$role}'";
            }

            $assignments = $this->parseAssignments((string) ($row['subject_assignments'] ?? ''), $subjects, $classes, $errors);
            if ($assignments && ! $activeYear) {
                $errors[] = 'Subject assignments given but no active academic year is set';
            }

            $dob = $this->parseDate($row['date_of_birth'] ?? null);
            $joined = $this->parseDate($row['joining_date'] ?? null);
            if (! empty($row['date_of_birth']) && ! $dob) {
                $errors[] = "Unreadable Date of Birth '{$row['date_of_birth']}'";
            }
            if (! empty($row['joining_date']) && ! $joined) {
                $errors[] = "Unreadable Joining Date '{$row['joining_date']}'";
            }

            // ── Duplicate detection: Staff ID → Ghana Card → phone → name+DOB ──
            $ghanaCard = (string) ($row['ghana_card_number'] ?? '') ?: null;
            $existing = $this->findExisting($staffId, $ghanaCard, $phone, $fullName, $dob);

            if ($email && ! $existing && User::where('email', $email)->exists()) {
                $errors[] = "Email '{$email}' already belongs to another user account";
            }

            if ($errors) {
                $result['errors'][$rowNo] = implode('; ', $errors);

                continue;
            }

            if ($existing && $duplicates === 'skip') {
                $result['skipped']++;

                continue;
            }

            if ($dryRun) {
                $existing ? $result['updated']++ : $result['created']++;

                continue;
            }

            // ── Persist (each row in its own transaction) ───────────────
            try {
                DB::transaction(function () use (
                    $existing, $schoolId, $activeYear, $fullName, $gender, $phone, $email,
                    $employmentType, $departmentId, $role, $assignments, $dob, $joined,
                    $ghanaCard, $staffId, $row, &$result
                ) {
                    $fields = [
                        'full_name' => $fullName,
                        'gender' => $gender,
                        'phone_number' => $phone,
                        'email' => $email,
                        'employment_type' => $employmentType,
                        'department_id' => $departmentId,
                        'specialization' => (string) ($row['specialization'] ?? '') ?: null,
                        'date_of_birth' => $dob,
                        'joining_date' => $joined,
                        'ghana_card_number' => $ghanaCard,
                        'emergency_contact_phone' => $this->phoneString($row['emergency_contact_phone'] ?? null),
                        'address' => (string) ($row['address'] ?? '') ?: null,
                    ];

                    if ($existing) {
                        // Update only fields the row actually provides
                        $existing->update(array_filter($fields, fn ($v) => $v !== null));
                        $staff = $existing;
                        $result['updated']++;
                    } else {
                        $fields['school_id'] = $schoolId;
                        $fields['status'] = 'active';
                        $fields['staff_number'] = $staffId;

                        if ($email) {
                            $user = User::create([
                                'name' => $fullName,
                                'email' => $email,
                                'phone' => $phone,
                                'school_id' => $schoolId,
                                'password' => Hash::make(self::DEFAULT_PASSWORD),
                                'username' => Str::slug($fullName.'_'.$staffId),
                                'is_active' => true,
                                'force_password_change' => true,
                            ]);
                            if ($role) {
                                $user->syncRoles([$role]);
                            }
                            $fields['user_id'] = $user->id;
                        }

                        $staff = Staff::create($fields);
                        $result['created']++;
                    }

                    if ($role && $existing?->user) {
                        $existing->user->syncRoles([$role]);
                    }

                    // Replace this year's assignments only when the row provides any
                    if ($assignments && $activeYear) {
                        StaffSubject::withoutGlobalScope('school')
                            ->where('staff_id', $staff->id)
                            ->where('academic_year_id', $activeYear->id)
                            ->delete();
                        foreach ($assignments as [$subjectId, $classId]) {
                            StaffSubject::create([
                                'school_id' => $schoolId,
                                'staff_id' => $staff->id,
                                'subject_id' => $subjectId,
                                'class_id' => $classId,
                                'academic_year_id' => $activeYear->id,
                            ]);
                        }
                    }
                });
            } catch (\Throwable $e) {
                $result['errors'][$rowNo] = 'Save failed: '.$e->getMessage();
            }
        }

        if (! $dryRun) {
            ImportLog::create([
                'school_id' => $schoolId,
                'user_id' => auth()->id(),
                'type' => 'staff',
                'filename' => $file->getClientOriginalName(),
                'total_rows' => $result['total'],
                'saved_rows' => $result['created'] + $result['updated'],
                'error_count' => count($result['errors']),
                'status' => count($result['errors']) === $result['total'] && $result['total'] > 0 ? 'failed' : 'completed',
            ]);
        }

        return $result;
    }

    /** "Chemistry: Form 1A, Form 2B; ICT: Form 3C" → [[subject_id, class_id], …] */
    private function parseAssignments(string $raw, Collection $subjects, Collection $classes, array &$errors): array
    {
        if ($raw === '') {
            return [];
        }

        $pairs = [];
        foreach (array_filter(array_map('trim', explode(';', $raw))) as $group) {
            if (! str_contains($group, ':')) {
                $errors[] = "Assignment '{$group}' must use 'Subject: Class, Class' format";

                continue;
            }
            [$subjectName, $classList] = array_map('trim', explode(':', $group, 2));
            $subjectId = $subjects[mb_strtolower($subjectName)] ?? null;
            if (! $subjectId) {
                $errors[] = "Unknown subject '{$subjectName}'";

                continue;
            }
            foreach (array_filter(array_map('trim', explode(',', $classList))) as $className) {
                $classId = $classes[mb_strtolower($className)] ?? null;
                $classId ? $pairs[] = [$subjectId, $classId] : $errors[] = "Unknown class '{$className}'";
            }
        }

        return $pairs;
    }

    private function findExisting(?string $staffId, ?string $ghanaCard, ?string $phone, string $name, ?Carbon $dob): ?Staff
    {
        if ($staffId && ($s = Staff::where('staff_number', $staffId)->first())) {
            return $s;
        }
        if ($ghanaCard && ($s = Staff::where('ghana_card_number', $ghanaCard)->first())) {
            return $s;
        }
        if ($phone && ($s = Staff::where('phone_number', $phone)->first())) {
            return $s;
        }
        if ($name && $dob) {
            return Staff::whereRaw('LOWER(full_name) = ?', [mb_strtolower($name)])
                ->whereDate('date_of_birth', $dob->toDateString())
                ->first();
        }

        return null;
    }

    /** Excel numeric cells drop leading zeros — restore Ghana's 0-prefix for 9-digit numbers. */
    private function phoneString(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = is_numeric($v) ? sprintf('%.0f', (float) $v) : (string) $v;
        $s = preg_replace('/[^\d+]/', '', $s);
        if (strlen($s) === 9 && ! str_starts_with($s, '0') && ! str_starts_with($s, '+')) {
            $s = '0'.$s;
        }

        return $s ?: null;
    }

    private function parseDate(mixed $v): ?Carbon
    {
        if ($v === null || $v === '') {
            return null;
        }
        try {
            if (is_numeric($v)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v));
            }

            return Carbon::parse((string) $v);
        } catch (\Throwable) {
            return null;
        }
    }
}
