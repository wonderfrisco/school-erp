<?php

namespace App\Jobs;

use App\Enums\AdmissionStatus;
use App\Models\Gender;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProtocolImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        private array $rows,
        private int $schoolId,
        private int $userId
    ) {}

    public function handle(): void
    {
        $cacheKey = "protocol_import_{$this->schoolId}_{$this->userId}";
        $total = count($this->rows);
        $saved = 0;
        $errors = [];

        DB::transaction(function () use ($cacheKey, &$saved, &$errors, $total) {
            foreach ($this->rows as $i => $row) {
                try {
                    // ── Index Number ──────────────────────────────────────────────
                    // Human-readable header "Index Number" → key "index number"
                    // Legacy snake_case "index_number" also accepted.
                    $indexNum = trim(
                        $row['index_number'] ?? $row['index number'] ?? $row[0] ?? ''
                    );
                    if (! $indexNum) {
                        continue;
                    }

                    // ── Full Name ─────────────────────────────────────────────────
                    // Human-readable "Full Name" → key "full name"
                    // Falls back to combined first + other + last name columns.
                    $fullName = strtoupper(trim(
                        $row['full_name'] ?? $row['full name'] ?? implode(' ', array_filter([
                            trim($row['first_name'] ?? $row[1] ?? ''),
                            trim($row['other_names'] ?? $row[3] ?? ''),
                            trim($row['last_name'] ?? $row[2] ?? ''),
                        ]))
                    ));

                    // ── Gender ────────────────────────────────────────────────────
                    // Accepts "Male"/"Female" (dropdown) or "male"/"female" (legacy).
                    $gRaw = strtolower(trim(
                        $row['gender'] ?? $row['gender (male/female)'] ?? $row[4] ?? 'male'
                    ));

                    // ── Date of Birth ─────────────────────────────────────────────
                    // "Date of Birth" → key "date of birth"; legacy "date_of_birth".
                    $dob = trim(
                        $row['date_of_birth'] ?? $row['date of birth'] ??
                        $row['date_of_birth (yyyy-mm-dd)'] ?? $row[5] ?? null
                    ) ?: null;

                    // ── Contact ───────────────────────────────────────────────────
                    $contact = trim($row['contact'] ?? $row[6] ?? '') ?: null;

                    // ── Day/Boarding status ───────────────────────────────────────
                    // "Day/Boarding" → key "day/boarding"; legacy "status".
                    $status = trim(
                        $row['day/boarding'] ?? $row['status'] ??
                        $row['status (day/boarding)'] ?? $row[7] ?? 'Day'
                    ) ?: 'Day';

                    // ── Program ───────────────────────────────────────────────────
                    $program = trim($row['program'] ?? $row[8] ?? '') ?: null;

                    // ── Basic School ──────────────────────────────────────────────
                    // "Basic School" → key "basic school"; legacy "basic_school".
                    $basicSchool = trim($row['basic_school'] ?? $row['basic school'] ?? '') ?: null;

                    // ── Exam Year ─────────────────────────────────────────────────
                    // "Exam Year" → key "exam year"; legacy "exam_year".
                    $examYear = trim($row['exam_year'] ?? $row['exam year'] ?? '') ?: null;
                    if ($examYear !== null) {
                        $examYear = (int) $examYear ?: null;
                    }

                    // ── Aggregate ─────────────────────────────────────────────────
                    $aggregate = trim($row['aggregate'] ?? '') ?: null;
                    if ($aggregate !== null) {
                        $aggregate = (int) $aggregate ?: null;
                    }

                    // ── Raw Score ─────────────────────────────────────────────────
                    // "Raw Score" → key "raw score"; legacy "raw_score".
                    $rawScore = trim($row['raw_score'] ?? $row['raw score'] ?? '') ?: null;
                    if ($rawScore !== null) {
                        $rawScore = is_numeric($rawScore) ? (float) $rawScore : null;
                    }

                    // ── Region ────────────────────────────────────────────────────
                    $region = trim($row['region'] ?? '') ?: null;

                    // ── District ──────────────────────────────────────────────────
                    $district = trim($row['district'] ?? '') ?: null;

                    // ── Nationality ───────────────────────────────────────────────
                    $nationality = trim($row['nationality'] ?? $row[9] ?? 'Ghanaian') ?: 'Ghanaian';

                    $data = [
                        'full_name' => $fullName,
                        'gender_id' => Gender::idFrom($gRaw),
                        'date_of_birth' => $dob,
                        'contact' => $contact,
                        'status' => $status,
                        'program' => $program,
                        'basic_school' => $basicSchool,
                        'exam_year' => $examYear,
                        'aggregate' => $aggregate,
                        'raw_score' => $rawScore,
                        'region' => $region,
                        'district' => $district,
                        'nationality' => $nationality,
                        'is_protocol' => true,
                        'admission_status' => AdmissionStatus::Imported->value,
                        'is_active' => false,
                    ];

                    $existing = Student::where('school_id', $this->schoolId)
                        ->where('index_number', $indexNum)
                        ->first();

                    if ($existing) {
                        // Existing student: refresh data but never touch their admission
                        // stage, Day/Boarding status, programme, active or protocol flags.
                        unset($data['admission_status'], $data['status'], $data['program'],
                            $data['is_active'], $data['is_protocol']);
                        $existing->update($data);
                    } else {
                        Student::create($data + [
                            'school_id' => $this->schoolId,
                            'index_number' => $indexNum,
                        ]);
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
            'progress' => 100,
            'done' => true,
        ], 3600);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ProtocolImportJob permanently failed: '.$e->getMessage());
    }
}
