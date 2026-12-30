<?php

namespace App\Jobs;

use App\Enums\AdmissionStatus;
use App\Events\StudentEnrolled;
use App\Models\Gender;
use App\Models\Guardian;
use App\Models\HealthRecord;
use App\Models\House;
use App\Models\SchoolClass;
use App\Models\Stream;
use App\Models\Student;
use App\Services\EnrolmentService;
use App\Services\HouseService;
use App\Support\PhoneNumber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FullStudentImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    /**
     * Map every known human-readable column header variant (lower-cased) to
     * the canonical snake_case key used throughout this job.
     * Keys already in snake_case are also listed so they pass through unchanged.
     */
    private const COLUMN_ALIASES = [
        // ── S/N (display counter — skip) ─────────────────────────────────
        's/n' => 'sn',
        'sn' => 'sn',
        '#' => 'sn',
        'no.' => 'sn',
        'no' => 'sn',

        // ── Student identity ──────────────────────────────────────────────
        'index number' => 'index_number',
        'index no' => 'index_number',
        'index no.' => 'index_number',

        'name' => 'full_name',
        'student name' => 'full_name',
        'full name' => 'full_name',

        'sex' => 'gender',

        'date of birth' => 'date_of_birth',
        'dob' => 'date_of_birth',

        'place of birth' => 'place_of_birth',

        // ── Contact ───────────────────────────────────────────────────────
        'phone' => 'contact',
        'phone number' => 'contact',
        'mobile' => 'contact',
        'telephone' => 'contact',
        'email address' => 'email',

        // ── Status (Day/Boarding) ─────────────────────────────────────────
        'residence type' => 'status',
        'day/boarding' => 'status',
        'boarding status' => 'status',

        // ── Program ───────────────────────────────────────────────────────
        'programme' => 'program',
        'learning area' => 'program',
        'course' => 'program',
        'subject combination' => 'program',

        // ── Class / stream / house ────────────────────────────────────────
        'form' => 'class',
        'year group' => 'class',
        'class name' => 'class',

        // ── Personal details ──────────────────────────────────────────────
        'nation' => 'nationality',

        'home town' => 'hometown',
        'home_town' => 'hometown',

        'residential address' => 'residential_address',
        'address' => 'residential_address',
        'home address' => 'residential_address',

        'basic school' => 'basic_school',
        'previous school' => 'basic_school',
        'feeder school' => 'basic_school',
        'last school' => 'basic_school',

        // ── Academic ──────────────────────────────────────────────────────
        'raw score' => 'raw_score',
        'exam year' => 'exam_year',

        'enrolment code' => 'enrollment_code',
        'enrollment code' => 'enrollment_code',
        'student code' => 'enrollment_code',

        // ── Admission meta ────────────────────────────────────────────────
        'admission date' => 'admission_date',
        'date of admission' => 'admission_date',
        'admission status' => 'admission_status',
        'is active' => 'is_active',
        'active' => 'is_active',
        'is protocol' => 'is_protocol',

        // ── Primary guardian ──────────────────────────────────────────────
        'guardian name' => 'guardian_name',
        'parent name' => 'guardian_name',
        'parent/guardian name' => 'guardian_name',
        'father/mother name' => 'guardian_name',

        'guardian contact' => 'guardian_contact',
        'guardian phone' => 'guardian_contact',
        'parent/guardian phone' => 'guardian_contact',
        'parent phone' => 'guardian_contact',
        'parent contact' => 'guardian_contact',

        'guardian relationship' => 'guardian_relationship',
        'parent/guardian relationship' => 'guardian_relationship',
        'relationship' => 'guardian_relationship',

        'guardian email' => 'guardian_email',
        'parent/guardian email' => 'guardian_email',
        'parent email' => 'guardian_email',

        'guardian occupation' => 'guardian_occupation',
        'parent/guardian occupation' => 'guardian_occupation',
        'parent occupation' => 'guardian_occupation',

        'guardian address' => 'guardian_address',
        'parent/guardian address' => 'guardian_address',
        'parent/guardian home' => 'guardian_address',
        'parent address' => 'guardian_address',

        // ── Emergency / secondary contact ─────────────────────────────────
        'emergency name' => 'emergency_name',
        'emergency contact name' => 'emergency_name',

        'emergency phone' => 'emergency_phone',
        'emergency contact phone' => 'emergency_phone',
        'emergency contact' => 'emergency_phone',

        'emergency home' => 'emergency_address',
        'emergency address' => 'emergency_address',
        'emergency contact address' => 'emergency_address',

        'emergency occupation' => 'emergency_occupation',
        'emergency contact occupation' => 'emergency_occupation',

        'emergency relationship' => 'emergency_relationship',
        'emergency contact relationship' => 'emergency_relationship',

        // ── Health records ────────────────────────────────────────────────
        'disability' => 'disabilities',
        'known conditions' => 'known_conditions',
        'known_condition' => 'known_conditions',
        'medications' => 'current_medications',
        'current medications' => 'current_medications',
        'medical conditions' => 'medical_conditions',
        'blood group' => 'blood_group',
        'blood type' => 'blood_group',
    ];

    public function __construct(
        private array $rows,
        private int $schoolId,
        private int $userId,
        private ?int $academicYearId = null,
    ) {}

    public function handle(HouseService $houseService, EnrolmentService $enrolmentService): void
    {
        $cacheKey = "full_import_{$this->schoolId}_{$this->userId}";
        $total = count($this->rows);
        $saved = 0;
        $errors = [];
        $phoneIssues = 0;

        // Resolve academic year: use the one passed in, or fall back to the
        // school's currently-active year.
        $academicYearId = $this->academicYearId ?? DB::table('academic_years')
            ->where('school_id', $this->schoolId)
            ->where('is_active', true)
            ->value('id');

        // Pre-load lookup maps (name → id) for performance
        $classes = SchoolClass::where('school_id', $this->schoolId)->pluck('id', 'name')->toArray();
        $streams = Stream::where('school_id', $this->schoolId)->pluck('id', 'name')->toArray();
        $houses = House::where('school_id', $this->schoolId)->pluck('id', 'name')->toArray();
        $programs = DB::table('programs')
            ->where('school_id', $this->schoolId)
            ->get(['id', 'name', 'code'])
            ->flatMap(fn ($p) => [
                strtolower($p->name) => $p->id,
                strtolower($p->code) => $p->id,
            ])->toArray();

        DB::transaction(function () use (
            $houseService, $enrolmentService, $academicYearId,
            $classes, $streams, $houses, $programs,
            $cacheKey, &$saved, &$errors, &$phoneIssues, $total
        ) {
            foreach ($this->rows as $i => $row) {
                try {
                    // ── 1. Translate human-readable headers → snake_case ──
                    $row = $this->normalizeRow($row);

                    $indexNum = trim($row['index_number'] ?? '');
                    if (! $indexNum) {
                        continue;
                    }

                    // ── 2. Full name ──────────────────────────────────────
                    // "Name" in the file maps to full_name after normalizeRow()
                    $fullName = strtoupper(trim(
                        $row['full_name'] ?? implode(' ', array_filter([
                            trim($row['first_name'] ?? ''),
                            trim($row['other_names'] ?? ''),
                            trim($row['last_name'] ?? ''),
                        ]))
                    ));
                    if (! $fullName) {
                        continue;
                    }

                    // ── 3. Lookups ────────────────────────────────────────
                    $classId = $this->lookupByName($classes, $row['class'] ?? '');
                    $streamId = $this->lookupByName($streams, $row['stream'] ?? '');
                    $houseId = $this->lookupByName($houses, $row['house'] ?? '');

                    $programRaw = trim($row['program'] ?? '');
                    $programId = $programRaw
                        ? ($programs[strtolower($programRaw)] ?? null)
                        : null;

                    // ── 4. Admission status — default to 'admitted' ───────
                    $admissionStatus = strtolower(trim($row['admission_status'] ?? ''));
                    if (! in_array($admissionStatus, AdmissionStatus::values(), true)) {
                        $admissionStatus = AdmissionStatus::Admitted->value;
                    }

                    // ── 5. Status (Day / Boarding) ────────────────────────
                    $status = ucfirst(strtolower(trim($row['status'] ?? 'Day')));
                    if (! in_array($status, ['Day', 'Boarding'])) {
                        $status = 'Day';
                    }

                    // ── 6. Gender ─────────────────────────────────────────
                    $gRaw = strtolower(trim($row['gender'] ?? 'male'));
                    $genderId = Gender::idFrom($gRaw);

                    // ── 7. Upsert student ─────────────────────────────────
                    $matchKey = ['index_number' => $indexNum, 'school_id' => $this->schoolId];
                    $studentData = [
                        'full_name' => $fullName,
                        'academic_year_id' => $academicYearId,
                        'gender_id' => $genderId,
                        'date_of_birth' => $this->n($row['date_of_birth'] ?? ''),
                        'place_of_birth' => $this->n($row['place_of_birth'] ?? ''),
                        'contact' => $this->n($this->tidyPhones((string) ($row['contact'] ?? ''), $phoneIssues)[0]),
                        'email' => $this->n($row['email'] ?? ''),
                        'status' => $status,
                        'program_id' => $programId,
                        'nationality' => trim($row['nationality'] ?? 'Ghanaian') ?: 'Ghanaian',
                        'religion' => $this->n($row['religion'] ?? ''),
                        'region' => $this->n($row['region'] ?? ''),
                        'district' => $this->n($row['district'] ?? ''),
                        'hometown' => $this->n($row['hometown'] ?? ''),
                        'residential_address' => $this->n($row['residential_address'] ?? ''),
                        'basic_school' => $this->n($row['basic_school'] ?? ''),
                        'enrollment_code' => $this->n($row['enrollment_code'] ?? ''),
                        'raw_score' => is_numeric($row['raw_score'] ?? '') ? (float) $row['raw_score'] : null,
                        'aggregate' => is_numeric($row['aggregate'] ?? '') ? (int) $row['aggregate'] : null,
                        'exam_year' => $this->n($row['exam_year'] ?? ''),
                        'class_id' => $classId,
                        'stream_id' => $streamId,
                        'house_id' => $houseId,
                        'admission_date' => $this->n($row['admission_date'] ?? ''),
                        'admission_status' => $admissionStatus,
                        'is_protocol' => strtolower(trim($row['is_protocol'] ?? 'no')) === 'yes',
                        'is_active' => strtolower(trim($row['is_active'] ?? 'yes')) !== 'no',
                    ];

                    // Existing students keep their admission stage, Day/Boarding
                    // status, programme, active and protocol flags — only new
                    // students take those values from the file.
                    $existing = Student::where($matchKey)->first();
                    if ($existing) {
                        unset($studentData['admission_status'], $studentData['status'],
                            $studentData['program_id'], $studentData['is_active'],
                            $studentData['is_protocol']);
                    }

                    try {
                        $student = $existing
                            ? tap($existing)->update($studentData)
                            : Student::create($studentData + $matchKey);
                    } catch (UniqueConstraintViolationException $e) {
                        // enrollment_code is already held by another student in this school
                        // (common in migration files where a batch/school code is shared).
                        // Retry without it — the code can be corrected manually later.
                        unset($studentData['enrollment_code']);
                        $student = $existing
                            ? tap($existing)->update($studentData)
                            : Student::create($studentData + $matchKey);
                    }

                    if ($student->wasRecentlyCreated) {
                        event(new StudentEnrolled($student, 'import'));
                    }

                    // ── 8. Auto-assign house for boarding students ─────────
                    // Legacy behaviour only: no day-student assignment, no
                    // "pending" overflow flag when houses are full/closed —
                    // that treatment is reserved for the admission form flow.
                    if ($student->status === 'Boarding' && ! $student->house_id) {
                        $houseService->autoAssign($student, allowOverflow: false);
                    }

                    // ── 9. Enrolment record for the selected academic year ──
                    // This is what links the student to their year+class in the
                    // student_enrolments table, keeping year data separate.
                    if ($classId && $academicYearId) {
                        $enrolmentService->sync($student, $classId, $streamId, $academicYearId);
                    }

                    // ── 10. Primary guardian ──────────────────────────────
                    $gName = trim($row['guardian_name'] ?? '');
                    // Numbers are kept one per field: a second number in the
                    // guardian's cell moves to the emergency contact when that is empty.
                    $gPhones = $this->tidyPhones((string) ($row['guardian_contact'] ?? ''), $phoneIssues);
                    $ePhones = $this->tidyPhones((string) ($row['emergency_phone'] ?? ''), $phoneIssues);
                    if (isset($gPhones[1]) && $ePhones[0] === '' && trim($row['emergency_name'] ?? '') !== '') {
                        $ePhones = [array_splice($gPhones, 1, 1)[0]];
                    }
                    $gContact = implode(' / ', $gPhones);
                    $eContact = implode(' / ', $ePhones);
                    if ($gName || $gContact) {
                        Guardian::updateOrCreate(
                            ['student_id' => $student->id, 'priority' => 'primary'],
                            [
                                'school_id' => $this->schoolId,
                                'name' => $gName ?: 'Unknown',
                                'phone_number' => $gContact,
                                'relationship' => $this->normalizeRelationship($row['guardian_relationship'] ?? ''),
                                'email' => $this->n($row['guardian_email'] ?? ''),
                                'occupation' => $this->n($row['guardian_occupation'] ?? ''),
                                'address' => $this->n($row['guardian_address'] ?? ''),
                            ]
                        );
                    }

                    // ── 11. Secondary / emergency contact ─────────────────
                    $eName = trim($row['emergency_name'] ?? '');
                    if ($eName || $eContact) {
                        Guardian::updateOrCreate(
                            ['student_id' => $student->id, 'priority' => 'secondary'],
                            [
                                'school_id' => $this->schoolId,
                                'name' => $eName ?: 'Unknown',
                                'phone_number' => $eContact,
                                'relationship' => $this->normalizeRelationship($row['emergency_relationship'] ?? ''),
                                'occupation' => $this->n($row['emergency_occupation'] ?? ''),
                                'address' => $this->n($row['emergency_address'] ?? ''),
                            ]
                        );
                    }

                    // ── 12. Health record ─────────────────────────────────
                    $health = array_filter([
                        'disabilities' => $this->n($row['disabilities'] ?? ''),
                        'allergies' => $this->n($row['allergies'] ?? ''),
                        'current_medications' => $this->n($row['current_medications'] ?? ''),
                        'known_conditions' => $this->n($row['known_conditions'] ?? ''),
                        'medical_conditions' => $this->n($row['medical_conditions'] ?? ''),
                        'blood_group' => $this->n($row['blood_group'] ?? ''),
                    ]);
                    if ($health) {
                        HealthRecord::updateOrCreate(
                            ['student_id' => $student->id],
                            array_merge(['school_id' => $this->schoolId], $health)
                        );
                    }

                    $saved++;
                } catch (\Throwable $e) {
                    $errors[] = 'Row '.($i + 2).': '.$e->getMessage();
                }

                if ($i % 50 === 0) {
                    Cache::put($cacheKey, [
                        'total' => $total,
                        'saved' => $saved,
                        'errors' => count($errors),
                        'progress' => round(($i / $total) * 100),
                    ], 3600);
                }
            }
        });

        Cache::put($cacheKey, [
            'total' => $total,
            'saved' => $saved,
            'errors' => $errors,
            'phone_issues' => $phoneIssues,
            'progress' => 100,
            'done' => true,
        ], 3600);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    /**
     * Translate every row key from any known human-readable variant to its
     * canonical snake_case name using COLUMN_ALIASES.
     * Keys not in the alias map pass through unchanged.
     */
    private function normalizeRow(array $row): array
    {
        $out = [];
        foreach ($row as $key => $value) {
            $lower = strtolower(trim((string) $key));
            $canonical = self::COLUMN_ALIASES[$lower] ?? $lower;
            $out[$canonical] = $value;
        }

        return $out;
    }

    /**
     * Case-insensitive name → id lookup against a pre-loaded pluck() array.
     */
    private function lookupByName(array $map, string $name): ?int
    {
        $name = trim($name);
        if (! $name) {
            return null;
        }
        if (isset($map[$name])) {
            return $map[$name];
        }
        $lower = strtolower($name);
        foreach ($map as $k => $id) {
            if (strtolower((string) $k) === $lower) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Map a free-text relationship value to one of the enum values allowed
     * by the guardians.relationship column:
     * father | mother | uncle | aunt | grandfather | grandmother |
     * brother | sister | guardian | other
     */
    private function normalizeRelationship(string $rel): string
    {
        $r = strtolower(trim($rel));

        return match (true) {
            in_array($r, ['father', 'dad', 'papa', 'daddy', 'paternal']) => 'father',
            in_array($r, ['mother', 'mom', 'mum', 'mama', 'mummy', 'maternal']) => 'mother',
            str_starts_with($r, 'uncle') => 'uncle',
            in_array($r, ['aunt', 'auntie', 'aunty']) => 'aunt',
            in_array($r, ['grandfather', 'grandpa', 'granddad', 'grandad']) => 'grandfather',
            in_array($r, ['grandmother', 'grandma', 'granny', 'nana']) => 'grandmother',
            str_starts_with($r, 'brother') => 'brother',
            str_starts_with($r, 'sister') => 'sister',
            str_starts_with($r, 'guardian') => 'guardian',
            default => 'other',
        };
    }

    /**
     * Return null for blank / whitespace-only strings, otherwise return the
     * trimmed value.  "n" stands for nullify-if-blank.
     */
    /**
     * Phone numbers in an imported cell, tidied (0244123456, +44… abroad).
     * A cell that can't be read is kept as typed and counted, so it shows
     * on the Numbers to fix page; an empty or "N/A" cell becomes ''.
     *
     * @return non-empty-list<string>
     */
    private function tidyPhones(string $raw, int &$issues): array
    {
        if (PhoneNumber::isBlank($raw)) {
            return [''];
        }
        if ($found = PhoneNumber::ghanaAll($raw)) {
            return array_map(fn ($n) => PhoneNumber::local($n), $found);
        }
        if ($abroad = PhoneNumber::abroad($raw)) {
            return [$abroad];
        }
        $issues++;

        return [trim($raw)];
    }

    private function n(mixed $v): ?string
    {
        $s = trim((string) $v);

        return $s === '' ? null : $s;
    }

    public function failed(\Throwable $e): void
    {
        Log::error('FullStudentImportJob permanently failed: file=$this->filePath: '.$e->getMessage());
    }
}
