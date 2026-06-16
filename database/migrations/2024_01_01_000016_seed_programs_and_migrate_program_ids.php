<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Seed default programs per school and back-fill program_id from program string */
    public function up(): void
    {
        $defaultPrograms = [
            // SHS programs (GES Ghana)
            ['name' => 'General Science',        'code' => 'SCI',  'level' => 'shs', 'sort_order' => 1],
            ['name' => 'General Arts',            'code' => 'ARTS', 'level' => 'shs', 'sort_order' => 2],
            ['name' => 'Business',                'code' => 'BUS',  'level' => 'shs', 'sort_order' => 3],
            ['name' => 'Visual Arts',             'code' => 'VIS',  'level' => 'shs', 'sort_order' => 4],
            ['name' => 'Home Economics',          'code' => 'HEC',  'level' => 'shs', 'sort_order' => 5],
            ['name' => 'Agricultural Science',    'code' => 'AGR',  'level' => 'shs', 'sort_order' => 6],
            ['name' => 'Technical',               'code' => 'TECH', 'level' => 'shs', 'sort_order' => 7],
            // JHS / General
            ['name' => 'General',                 'code' => 'GEN',  'level' => 'all', 'sort_order' => 8],
        ];

        $now    = now();
        $schools = DB::table('schools')->pluck('id');

        foreach ($schools as $schoolId) {
            $programMap = []; // string name → new program id

            // Insert default programs
            foreach ($defaultPrograms as $p) {
                $exists = DB::table('programs')
                    ->where('school_id', $schoolId)
                    ->where('name', $p['name'])
                    ->value('id');

                if (!$exists) {
                    $id = DB::table('programs')->insertGetId([
                        'school_id'   => $schoolId,
                        'name'        => $p['name'],
                        'code'        => $p['code'],
                        'level'       => $p['level'],
                        'sort_order'  => $p['sort_order'],
                        'is_active'   => true,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $programMap[strtolower($p['name'])] = $id;
                    // Also map variations
                    $programMap[strtolower($p['code'])] = $id;
                } else {
                    $programMap[strtolower($p['name'])] = $exists;
                    $programMap[strtolower($p['code'])] = $exists;
                }
            }

            // Back-fill students.program_id from program string
            $students = DB::table('students')
                ->where('school_id', $schoolId)
                ->whereNotNull('program')
                ->whereNull('program_id')
                ->get(['id', 'program']);

            foreach ($students as $student) {
                $key = strtolower(trim($student->program));
                $programId = $programMap[$key] ?? null;

                // Fuzzy match: check if any program name contains the string
                if (!$programId) {
                    foreach ($programMap as $pName => $pId) {
                        if (str_contains($key, $pName) || str_contains($pName, $key)) {
                            $programId = $pId;
                            break;
                        }
                    }
                }

                if ($programId) {
                    DB::table('students')
                        ->where('id', $student->id)
                        ->update(['program_id' => $programId]);
                }
            }

            // Back-fill classes.program_id
            $classes = DB::table('classes')
                ->where('school_id', $schoolId)
                ->whereNotNull('program')
                ->whereNull('program_id')
                ->get(['id', 'program']);

            foreach ($classes as $class) {
                $key       = strtolower(trim($class->program));
                $programId = $programMap[$key] ?? null;
                if ($programId) {
                    DB::table('classes')->where('id', $class->id)->update(['program_id' => $programId]);
                }
            }
        }
    }

    public function down(): void
    {
        DB::table('students')->update(['program_id' => null]);
        DB::table('classes')->update(['program_id' => null]);
        DB::table('programs')->truncate();
    }
};
