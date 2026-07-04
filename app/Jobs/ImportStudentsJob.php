<?php
namespace App\Jobs;

use App\Enums\AdmissionStatus;
use App\Models\{Student, Program};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\{DB, Cache, Log};
use Carbon\Carbon;

class ImportStudentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private array $rows,
        private int   $schoolId,
        private int   $userId
    ) {}

    public function handle(): void
    {
        $cacheKey = "import_{$this->schoolId}_{$this->userId}";
        $saved = 0; $created = 0; $updated = 0; $errors = [];

        // Normalise all rows to indexed arrays for consistent positional access
        // If CSV with headers: strip header row and use array_values() on each data row
        $first = $this->rows[0] ?? [];
        $isAssoc = is_string(array_key_first($first));

        if ($isAssoc) {
            // CSV with header row — rows are already data rows (parseCsv skipped the header)
            // Convert associative to indexed using array_values()
            $rows = array_map(fn($r) => array_values($r), $this->rows);
            $startRow = 0;
        } else {
            // Excel indexed rows — first row may be the header
            $rows = $this->rows;
            $startRow = (strtolower(trim($first[0] ?? '')) === 'index number') ? 1 : 0;
        }

        // Simple positional getter
        $get = fn(array $row, int $idx): string => trim((string)($row[$idx] ?? ''));

        // Alias map for common GES shorthand → full programme name
        $aliasMap = [
            // General Science
            'gen. sci'           => 'General Science',
            'gen.sci'            => 'General Science',
            'gen sci'            => 'General Science',
            'general science'    => 'General Science',
            'genscience'         => 'General Science',
            // General Arts
            'gen. arts'          => 'General Arts',
            'gen.arts'           => 'General Arts',
            'gen arts'           => 'General Arts',
            'gen. art'           => 'General Arts',
            'gen.art'            => 'General Arts',
            'gen art'            => 'General Arts',
            'general arts'       => 'General Arts',
            'general art'        => 'General Arts',
            // Business
            'business'           => 'Business',
            'business studies'   => 'Business',
            'bus. studies'       => 'Business',
            'bus studies'        => 'Business',
            'bus.'               => 'Business',
            'bus'                => 'Business',
            // Home Economics
            'home eco'           => 'Home Economics',
            'home eco.'          => 'Home Economics',
            'home economics'     => 'Home Economics',
            'home econs'         => 'Home Economics',
            'home. eco'          => 'Home Economics',
            'hom. econ'          => 'Home Economics',
            'hom. econ.'         => 'Home Economics',
            'hom econ'           => 'Home Economics',
            'hom.econ'           => 'Home Economics',
            'hom.econ.'          => 'Home Economics',
            'h. econ'            => 'Home Economics',
            'h.econ'             => 'Home Economics',
            'home econ'          => 'Home Economics',
            'home econ.'         => 'Home Economics',
            // Visual Arts
            'visual art'         => 'Visual Arts',
            'visual arts'        => 'Visual Arts',
            'vis. arts'          => 'Visual Arts',
            'vis arts'           => 'Visual Arts',
            // Agricultural Science
            'agric'              => 'Agricultural Science',
            'agric.'             => 'Agricultural Science',
            'agric. sci'         => 'Agricultural Science',
            'agric sci'          => 'Agricultural Science',
            'agriculture'        => 'Agricultural Science',
            'agricultural science' => 'Agricultural Science',
            // Technical
            'tech'               => 'Technical',
            'technical'          => 'Technical',
            'tech. voc'          => 'Technical/Vocational',
            'tech voc'           => 'Technical/Vocational',
        ];

        // Program resolver — auto-creates program if not found
        $programCache = []; // local cache within this import run
        // Returns ['id' => int, 'name' => string] or null
        $resolveProgram = function(string $placed) use (&$programCache, $aliasMap): ?array {
            $placed = trim($placed);
            if ($placed === '') return null;

            $key       = strtolower($placed);
            $canonical = $aliasMap[$key] ?? $placed; // resolve alias to full name
            $canonical = ucwords(strtolower($canonical));

            if (isset($programCache[$canonical])) return $programCache[$canonical];

            // Try to find existing program (case-insensitive)
            $program = Program::where('school_id', $this->schoolId)
                ->whereRaw('LOWER(name) = ?', [strtolower($canonical)])
                ->first();

            if (!$program) {
                // Auto-create the program with the full canonical name
                $program = Program::create([
                    'school_id'  => $this->schoolId,
                    'name'       => $canonical,
                    'level'      => 'shs',
                    'is_active'  => true,
                    'sort_order' => 0,
                ]);
                \Illuminate\Support\Facades\Log::info("ImportStudentsJob: auto-created program [{$canonical}] for school {$this->schoolId}");
            }

            $result = ['id' => $program->id, 'name' => $program->name];
            $programCache[$canonical] = $result;
            return $result;
        };

        DB::transaction(function () use ($rows, $startRow, $resolveProgram, $get, &$saved, &$created, &$updated, &$errors) {
            foreach ($rows as $i => $row) {
                if ($i < $startRow) continue;
                // Skip empty rows
                if (empty(trim((string)($row[0] ?? '')))) continue;

                try {
                    // PhpSpreadsheet strips leading zeros from numeric cells.
                    // GES index numbers are 12 digits — pad back if needed.
                    $rawIndex    = $get($row, 0);
                    $indexNumber = strtoupper(trim((string)$rawIndex));
                    if (ctype_digit($indexNumber) && strlen($indexNumber) < 12) {
                        $indexNumber = str_pad($indexNumber, 12, '0', STR_PAD_LEFT);
                    }
                    $examYear      = trim($get($row, 1) ?? date('Y'));
                    $fullName      = strtoupper(trim($get($row, 2) ?? ''));
                    $genderRaw     = trim($get($row, 3) ?? 'male');
                    $dobRaw        = trim($get($row, 4) ?? '');
                    $phone         = trim($get($row, 5) ?? '');
                    $basicSchool   = trim($get($row, 6) ?? '');
                    $regionText    = trim($get($row, 7) ?? '');
                    $districtText  = trim($get($row, 8) ?? '');
                    $aggregate     = is_numeric(trim($get($row, 9) ?? '')) ? (int)trim($get($row, 9)) : null;
                    $rawScore      = is_numeric(trim($get($row, 10) ?? '')) ? (float)trim($get($row, 10)) : null;
                    // col 11 = Placed School (destination school, ignored)
                    $placedProgram = trim($get($row, 12) ?? '');
                    $residenceType = trim($get($row, 13) ?? 'Day');

                    // Parse DOB — handle Excel serial dates and string formats
                    $dob = null;
                    if (!empty($dobRaw)) {
                        try {
                            if (is_numeric($dobRaw)) {
                                // Excel serial date
                                $dob = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$dobRaw))->format('Y-m-d');
                            } else {
                                $dob = Carbon::parse($dobRaw)->format('Y-m-d');
                            }
                        } catch (\Throwable) {
                            $dob = null;
                        }
                    }

                    // Normalise gender string without Enum dependency
                    $gNorm    = strtolower(trim($genderRaw));
                    $gender   = in_array($gNorm, ['female','f','girl','girls']) ? 'female' : 'male';
                    $genderId = $gender === 'female' ? 2 : 1; // Gender::FEMALE=2, Gender::MALE=1
                    $resolved  = $placedProgram ? $resolveProgram($placedProgram) : null;
                    $programId = $resolved['id'] ?? null;

                    $status = strtolower($residenceType) === 'boarding' ? 'Boarding' : 'Day';

                    // Guard: skip rows without an index number
                    if (empty($indexNumber)) {
                        $errors[] = "Row " . ($i + 1) . ": Missing index number — skipped.";
                        continue;
                    }

                    // Active academic year
                    $activeYearId = DB::table('academic_years')
                        ->where('school_id', $this->schoolId)
                        ->where('is_active', true)
                        ->value('id');

                    $student = Student::updateOrCreate(
                        ['school_id' => $this->schoolId, 'index_number' => $indexNumber],
                        [
                            'full_name'        => $fullName,
                            'gender_id'        => $genderId,
                            'date_of_birth'    => $dob,
                            'contact'          => $phone ?: null,
                            'basic_school'     => $basicSchool ?: null,
                            'region'           => $regionText ?: null,
                            'district'         => $districtText ?: null,
                            'academic_year_id' => $activeYearId,
                            'aggregate'        => $aggregate,
                            'raw_score'        => $rawScore,
                            'program_id'       => $programId,
                            'status'           => $status,
                            'exam_year'        => is_numeric($examYear) ? (int)$examYear : null,
                            'admission_status' => AdmissionStatus::Imported->value,
                            'is_active'        => true,
                        ]
                    );
                    $saved++;
                    $student->wasRecentlyCreated ? $created++ : $updated++;
                } catch (\Throwable $e) {
                    $errors[] = "Row " . ($i + 1) . ": " . $e->getMessage();
                    Log::error("Import row error", ['row' => $i, 'error' => $e->getMessage()]);
                }
            }
        });

        Cache::put($cacheKey, [
            'saved'   => $saved,
            'created' => $created,
            'updated' => $updated,
            'total'   => count($rows) - $startRow,
            'errors'  => $errors,
        ], now()->addMinutes(10));
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ImportStudentsJob permanently failed: ' . $e->getMessage());
    }
}