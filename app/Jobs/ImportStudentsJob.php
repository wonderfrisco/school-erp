<?php

namespace App\Jobs;

use App\Enums\AdmissionStatus;
use App\Models\Program;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportStudentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private array $rows,
        private int $schoolId,
        private int $userId
    ) {}

    public function handle(): void
    {
        $cacheKey = "import_{$this->schoolId}_{$this->userId}";
        $saved = 0;
        $created = 0;
        $updated = 0;
        $errors = [];

        // Rows arrive already header-stripped and name-keyed by the controller's
        // normalizeImportRows() (banner-aware — handles both a plain header-row-1
        // file and our own styled templates). The positional fallback below only
        // matters for the rare legacy file where no header row could be found at
        // all, in which case rows stay as PhpSpreadsheet's raw indexed arrays.
        $rows = $this->rows;

        // Reads a field by trying known column-name variants first, falling back
        // to the GES template's official column position.
        $get = function (array $row, array $keys, int $posIdx): string {
            foreach ($keys as $k) {
                if (array_key_exists($k, $row) && trim((string) $row[$k]) !== '') {
                    return trim((string) $row[$k]);
                }
            }

            return trim((string) ($row[$posIdx] ?? ''));
        };

        // Alias map for common GES shorthand → full programme name
        $aliasMap = [
            // General Science
            'gen. sci' => 'General Science',
            'gen.sci' => 'General Science',
            'gen sci' => 'General Science',
            'general science' => 'General Science',
            'genscience' => 'General Science',
            // General Arts
            'gen. arts' => 'General Arts',
            'gen.arts' => 'General Arts',
            'gen arts' => 'General Arts',
            'gen. art' => 'General Arts',
            'gen.art' => 'General Arts',
            'gen art' => 'General Arts',
            'general arts' => 'General Arts',
            'general art' => 'General Arts',
            // Business
            'business' => 'Business',
            'business studies' => 'Business',
            'bus. studies' => 'Business',
            'bus studies' => 'Business',
            'bus.' => 'Business',
            'bus' => 'Business',
            // Home Economics
            'home eco' => 'Home Economics',
            'home eco.' => 'Home Economics',
            'home economics' => 'Home Economics',
            'home econs' => 'Home Economics',
            'home. eco' => 'Home Economics',
            'hom. econ' => 'Home Economics',
            'hom. econ.' => 'Home Economics',
            'hom econ' => 'Home Economics',
            'hom.econ' => 'Home Economics',
            'hom.econ.' => 'Home Economics',
            'h. econ' => 'Home Economics',
            'h.econ' => 'Home Economics',
            'home econ' => 'Home Economics',
            'home econ.' => 'Home Economics',
            // Visual Arts
            'visual art' => 'Visual Arts',
            'visual arts' => 'Visual Arts',
            'vis. arts' => 'Visual Arts',
            'vis arts' => 'Visual Arts',
            // Agricultural Science
            'agric' => 'Agricultural Science',
            'agric.' => 'Agricultural Science',
            'agric. sci' => 'Agricultural Science',
            'agric sci' => 'Agricultural Science',
            'agriculture' => 'Agricultural Science',
            'agricultural science' => 'Agricultural Science',
            // Technical
            'tech' => 'Technical',
            'technical' => 'Technical',
            'tech. voc' => 'Technical/Vocational',
            'tech voc' => 'Technical/Vocational',
        ];

        // Program resolver — auto-creates program if not found
        $programCache = []; // local cache within this import run
        // Returns ['id' => int, 'name' => string] or null
        $resolveProgram = function (string $placed) use (&$programCache, $aliasMap): ?array {
            $placed = trim($placed);
            if ($placed === '') {
                return null;
            }

            $key = strtolower($placed);
            $canonical = $aliasMap[$key] ?? $placed; // resolve alias to full name
            $canonical = ucwords(strtolower($canonical));

            if (isset($programCache[$canonical])) {
                return $programCache[$canonical];
            }

            // Try to find existing program (case-insensitive)
            $program = Program::where('school_id', $this->schoolId)
                ->whereRaw('LOWER(name) = ?', [strtolower($canonical)])
                ->first();

            if (! $program) {
                // Auto-create the program with the full canonical name
                $program = Program::create([
                    'school_id' => $this->schoolId,
                    'name' => $canonical,
                    'level' => 'shs',
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
                Log::info("ImportStudentsJob: auto-created program [{$canonical}] for school {$this->schoolId}");
            }

            $result = ['id' => $program->id, 'name' => $program->name];
            $programCache[$canonical] = $result;

            return $result;
        };

        DB::transaction(function () use ($rows, $resolveProgram, $get, &$saved, &$created, &$updated, &$errors) {
            foreach ($rows as $i => $row) {
                $row = (array) $row;

                // Skip fully blank rows silently (trailing spacer rows etc.)
                if (! array_filter($row, fn ($v) => trim((string) $v) !== '')) {
                    continue;
                }

                try {
                    // PhpSpreadsheet strips leading zeros from numeric cells.
                    // GES index numbers are 12 digits — pad back if needed.
                    $rawIndex = $get($row, ['index number', 'index_number'], 0);
                    $indexNumber = strtoupper($rawIndex);
                    if (ctype_digit($indexNumber) && strlen($indexNumber) < 12) {
                        $indexNumber = str_pad($indexNumber, 12, '0', STR_PAD_LEFT);
                    }
                    $examYear = $get($row, ['exam year', 'exam_year'], 1) ?: date('Y');
                    $fullName = strtoupper($get($row, ['name', 'full name', 'full_name'], 2));
                    $genderRaw = $get($row, ['gender'], 3) ?: 'male';
                    $dobRaw = $get($row, ['date of birth', 'date_of_birth', 'dob'], 4);
                    $phone = $get($row, ['phone number', 'phone_number', 'contact'], 5);
                    $basicSchool = $get($row, ['basic school', 'basic_school'], 6);
                    $regionText = $get($row, ['region'], 7);
                    $districtText = $get($row, ['district'], 8);
                    $aggregateRaw = $get($row, ['aggregate'], 9);
                    $rawScoreRaw = $get($row, ['raw score', 'raw_score'], 10);
                    // col 11 = Placed School (destination school, ignored)
                    $placedProgram = $get($row, ['placed program', 'placed_program'], 12);
                    $residenceType = $get($row, ['placed residence type', 'placed_residence_type'], 13) ?: 'Day';

                    $aggregate = is_numeric($aggregateRaw) ? (int) $aggregateRaw : null;
                    $rawScore = is_numeric($rawScoreRaw) ? (float) $rawScoreRaw : null;

                    // Parse DOB — handle Excel serial dates and string formats
                    $dob = null;
                    if (! empty($dobRaw)) {
                        try {
                            if (is_numeric($dobRaw)) {
                                // Excel serial date
                                $dob = Carbon::instance(Date::excelToDateTimeObject((float) $dobRaw))->format('Y-m-d');
                            } else {
                                $dob = Carbon::parse($dobRaw)->format('Y-m-d');
                            }
                        } catch (\Throwable) {
                            $dob = null;
                        }
                    }

                    // Normalise gender string without Enum dependency
                    $gNorm = strtolower(trim($genderRaw));
                    $gender = in_array($gNorm, ['female', 'f', 'girl', 'girls']) ? 'female' : 'male';
                    $genderId = $gender === 'female' ? 2 : 1; // Gender::FEMALE=2, Gender::MALE=1
                    $resolved = $placedProgram ? $resolveProgram($placedProgram) : null;
                    $programId = $resolved['id'] ?? null;

                    $status = strtolower($residenceType) === 'boarding' ? 'Boarding' : 'Day';

                    // Guard: skip rows without an index number
                    if (empty($indexNumber)) {
                        $errors[] = 'Row '.($i + 1).': Missing index number — skipped.';

                        continue;
                    }

                    // Active academic year
                    $activeYearId = DB::table('academic_years')
                        ->where('school_id', $this->schoolId)
                        ->where('is_active', true)
                        ->value('id');

                    $data = [
                        'full_name' => $fullName,
                        'gender_id' => $genderId,
                        'date_of_birth' => $dob,
                        'contact' => $phone ?: null,
                        'basic_school' => $basicSchool ?: null,
                        'region' => $regionText ?: null,
                        'district' => $districtText ?: null,
                        'academic_year_id' => $activeYearId,
                        'aggregate' => $aggregate,
                        'raw_score' => $rawScore,
                        'program_id' => $programId,
                        'status' => $status,
                        'exam_year' => is_numeric($examYear) ? (int) $examYear : null,
                        'admission_status' => AdmissionStatus::Imported->value,
                        'is_active' => true,
                    ];

                    $student = Student::where('school_id', $this->schoolId)
                        ->where('index_number', $indexNumber)
                        ->first();

                    if ($student) {
                        // Existing student: refresh data but never touch their
                        // admission stage, Day/Boarding status, programme, or active flag.
                        unset($data['admission_status'], $data['status'], $data['program_id'], $data['is_active']);
                        $student->update($data);
                        $updated++;
                    } else {
                        $student = Student::create($data + [
                            'school_id' => $this->schoolId,
                            'index_number' => $indexNumber,
                        ]);
                        $created++;
                    }
                    $saved++;
                } catch (\Throwable $e) {
                    $errors[] = 'Row '.($i + 1).': '.$e->getMessage();
                    Log::error('Import row error', ['row' => $i, 'error' => $e->getMessage()]);
                }
            }
        });

        Cache::put($cacheKey, [
            'saved' => $saved,
            'created' => $created,
            'updated' => $updated,
            'total' => count($rows),
            'errors' => $errors,
        ], now()->addMinutes(10));
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ImportStudentsJob permanently failed: '.$e->getMessage());
    }
}
