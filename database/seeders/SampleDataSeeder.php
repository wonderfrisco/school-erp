<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleDataSeeder extends Seeder
{
    /** Helper: insert-or-ignore via DB, then return the row as stdClass */
    private function upsert(string $table, array $match, array $extra = []): object
    {
        DB::table($table)->updateOrInsert($match, array_merge($match, $extra, [
            'created_at' => now(), 'updated_at' => now(),
        ]));
        return DB::table($table)->where($match)->first();
    }

    public function run(): void
    {
        // ──────────────────────────────────────────────────────────────────
        // 1. School
        // ──────────────────────────────────────────────────────────────────
        $school = $this->upsert('schools', ['slug' => 'ghana-heritage-shs'], [
            'name'              => 'Ghana Heritage Senior High School',
            'emis_code'         => 'GH-ASH-001',
            'address'           => 'P.O. Box 100, Kumasi, Ashanti Region',
            'phone'             => '0322012345',
            'email'             => 'admin@ghshs.edu.gh',
            'website'           => 'https://ghshs.edu.gh',
            'motto'             => 'Knowledge, Excellence, Service',
            'ges_region'        => 'Ashanti',
            'ges_district'      => 'Kumasi Metropolitan',
            'ges_circuit'       => 'Kumasi Circuit A',
            'headmaster_name'   => 'Dr. Emmanuel Osei',
            'sms_gateway'       => 'arkesel',
            'house_assignment_mode' => 'automatic',
            'housing_mode'      => 'single_sex',
            'library_fine_rate' => 1.00,
            'library_max_borrow_days' => 14,
            'is_active'         => true,
        ]);
        $schoolId = $school->id;

        // ──────────────────────────────────────────────────────────────────
        // 2. Colors
        // ──────────────────────────────────────────────────────────────────
        $colors = [];
        foreach ([
            ['name' => 'Red',    'hex_code' => '#ef4444'],
            ['name' => 'Blue',   'hex_code' => '#3b82f6'],
            ['name' => 'Green',  'hex_code' => '#22c55e'],
            ['name' => 'Yellow', 'hex_code' => '#eab308'],
        ] as $c) {
            $colors[$c['name']] = $this->upsert('colors',
                ['school_id' => $schoolId, 'name' => $c['name']],
                ['hex_code' => $c['hex_code']]
            );
        }

        // ──────────────────────────────────────────────────────────────────
        // 3. Academic Year & Term
        // ──────────────────────────────────────────────────────────────────
        $year = $this->upsert('academic_years',
            ['school_id' => $schoolId, 'name' => '2024/2025'],
            ['start_date' => '2024-09-01', 'end_date' => '2025-08-31', 'is_active' => true]
        );

        $this->upsert('terms',
            ['school_id' => $schoolId, 'academic_year_id' => $year->id, 'name' => 'Term 1'],
            ['start_date' => '2024-09-01', 'end_date' => '2024-12-20',
             'is_active' => true]
        );

        // ──────────────────────────────────────────────────────────────────
        // 4. Classes
        // ──────────────────────────────────────────────────────────────────
        $classes = [];
        foreach (['SHS 1' => 1, 'SHS 2' => 2, 'SHS 3' => 3] as $name => $levelNum) {
            $class = $this->upsert('classes',
                ['school_id' => $schoolId, 'name' => $name],
                ['level' => 'shs', 'level_number' => $levelNum, 'is_active' => true]
            );
            $classes[$name] = $class;
        }

        // ──────────────────────────────────────────────────────────────────
        // 5. Subjects
        // ──────────────────────────────────────────────────────────────────
        foreach ([
            ['name' => 'Core English',        'code' => 'ENG',   'type' => 'core'],
            ['name' => 'Core Mathematics',     'code' => 'MATH',  'type' => 'core'],
            ['name' => 'Integrated Science',   'code' => 'SCI',   'type' => 'core'],
            ['name' => 'Social Studies',       'code' => 'SOC',   'type' => 'core'],
            ['name' => 'Physics',              'code' => 'PHY',   'type' => 'elective'],
            ['name' => 'Chemistry',            'code' => 'CHEM',  'type' => 'elective'],
            ['name' => 'Biology',              'code' => 'BIO',   'type' => 'elective'],
            ['name' => 'Elective Mathematics', 'code' => 'EMATH', 'type' => 'elective'],
            ['name' => 'Economics',            'code' => 'ECO',   'type' => 'elective'],
            ['name' => 'Accounting',           'code' => 'ACCT',  'type' => 'elective'],
            ['name' => 'Business Management',  'code' => 'BUS',   'type' => 'elective'],
            ['name' => 'History',              'code' => 'HIST',  'type' => 'elective'],
            ['name' => 'Government',           'code' => 'GOVT',  'type' => 'elective'],
            ['name' => 'Literature in English','code' => 'LIT',   'type' => 'elective'],
            ['name' => 'ICT',                  'code' => 'ICT',   'type' => 'elective'],
        ] as $s) {
            $this->upsert('subjects',
                ['school_id' => $schoolId, 'code' => $s['code']],
                ['name' => $s['name'], 'type' => $s['type'], 'level' => 'shs', 'is_active' => true]
            );
        }

        // ──────────────────────────────────────────────────────────────────
        // 6. Houses
        // ──────────────────────────────────────────────────────────────────
        $houses = ['male' => [], 'female' => []];
        foreach ([
            ['name' => 'Asante House',  'gender' => 'male',   'capacity' => 80, 'color' => 'Blue'],
            ['name' => 'Denkyira House','gender' => 'male',   'capacity' => 80, 'color' => 'Red'],
            ['name' => 'Fante House',   'gender' => 'female', 'capacity' => 80, 'color' => 'Green'],
            ['name' => 'Ewe House',     'gender' => 'female', 'capacity' => 80, 'color' => 'Yellow'],
        ] as $hd) {
            $house = $this->upsert('houses',
                ['school_id' => $schoolId, 'name' => $hd['name']],
                ['gender' => $hd['gender'], 'gender_id' => \App\Models\Gender::idFrom($hd['gender']), 'capacity' => $hd['capacity'],
                 'current_count' => 0, 'color_id' => $colors[$hd['color']]->id, 'is_closed' => false]
            );
            $houses[$hd['gender']][] = $house;
        }

        // ──────────────────────────────────────────────────────────────────
        // 7. Users: super admin, school admin, headmaster
        //    (User model does NOT use HasSchoolTenant so Eloquent is fine)
        // ──────────────────────────────────────────────────────────────────
        $superAdmin = User::firstOrCreate(['email' => 'super@erp.edu.gh'], [
            'name' => 'Platform Super Admin', 'phone' => '0200000000',
            'school_id' => null, 'password' => Hash::make('superpassword'),
            'is_active' => true, 'username' => 'superadmin',
        ]);
        $superAdmin->syncRoles(['super_admin']);

        $adminUser = User::firstOrCreate(['email' => 'admin@ghshs.edu.gh'], [
            'name' => 'Samuel Asante', 'phone' => '0244000001',
            'school_id' => $schoolId, 'password' => Hash::make('password'),
            'is_active' => true, 'username' => 'admin_ghshs',
        ]);
        $adminUser->syncRoles(['school_admin']);

        $headmaster = User::firstOrCreate(['email' => 'headmaster@ghshs.edu.gh'], [
            'name' => 'Dr. Emmanuel Osei', 'phone' => '0244000002',
            'school_id' => $schoolId, 'password' => Hash::make('password'),
            'is_active' => true, 'username' => 'headmaster_ghshs',
        ]);
        $headmaster->syncRoles(['headmaster']);

        // ──────────────────────────────────────────────────────────────────
        // 8. Staff
        // ──────────────────────────────────────────────────────────────────
        $staffList = [
            ['name' => 'Akosua Mensah',    'role' => 'class_teacher',        'gender' => 'female', 'type' => 'teaching'],
            ['name' => 'Kwame Acheampong', 'role' => 'subject_teacher',       'gender' => 'male',   'type' => 'teaching'],
            ['name' => 'Abena Darko',      'role' => 'class_teacher',        'gender' => 'female', 'type' => 'teaching'],
            ['name' => 'Kofi Boateng',     'role' => 'subject_teacher',       'gender' => 'male',   'type' => 'teaching'],
            ['name' => 'Esi Asante',       'role' => 'librarian',             'gender' => 'female', 'type' => 'non-teaching'],
            ['name' => 'Yaw Owusu',        'role' => 'storekeeper',           'gender' => 'male',   'type' => 'non-teaching'],
            ['name' => 'Adwoa Boateng',    'role' => 'senior_house_mistress', 'gender' => 'female', 'type' => 'teaching'],
            ['name' => 'Kweku Asiedu',     'role' => 'senior_house_master',   'gender' => 'male',   'type' => 'teaching'],
        ];

        foreach ($staffList as $i => $sd) {
            $email = strtolower(str_replace(' ', '.', $sd['name'])) . '@ghshs.edu.gh';
            $staffUser = User::firstOrCreate(['email' => $email], [
                'name' => $sd['name'], 'school_id' => $schoolId,
                'password' => Hash::make('password'), 'is_active' => true,
                'username' => 'staff_' . ($i + 1),
            ]);
            $staffUser->syncRoles([$sd['role']]);

            $this->upsert('staff',
                ['user_id' => $staffUser->id, 'school_id' => $schoolId],
                [
                    'full_name'       => $sd['name'],
                    'staff_number'    => 'STAFF-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'gender'          => $sd['gender'],
                    'phone_number'    => '024410000' . ($i + 1),
                    'email'           => $email,
                    'status'          => 'active',
                    'employment_type' => $sd['type'],
                    'joining_date'    => '2020-01-01',
                ]
            );
        }

        // ──────────────────────────────────────────────────────────────────
        // 9. 30 Ghanaian SHS1 Students
        // ──────────────────────────────────────────────────────────────────
        $shs1 = $classes['SHS 1'];

        $programMap = DB::table('programs')
            ->where('school_id', $schoolId)
            ->pluck('id', 'name')
            ->mapWithKeys(fn($id, $name) => [strtolower($name) => $id])
            ->toArray();

        $resolveProgram = function(?string $name) use ($programMap): ?int {
            if (!$name) return null;
            $key = strtolower(trim($name));
            if (isset($programMap[$key])) return $programMap[$key];
            foreach ($programMap as $pName => $pId) {
                if (str_contains($pName, $key) || str_contains($key, $pName)) return $pId;
            }
            return null;
        };

        $studentsData = [
            ['name' => 'Kwame Asante Osei',   'gender' => 'male',   'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Abena Darkwah',        'gender' => 'female', 'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Kofi Adu Mensah',      'gender' => 'male',   'program' => 'General Science', 'status' => 'Day'],
            ['name' => 'Akosua Amponsah',      'gender' => 'female', 'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Yaw Boateng Frempong', 'gender' => 'male',   'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Ama Twum Danso',       'gender' => 'female', 'program' => 'General Science', 'status' => 'Day'],
            ['name' => 'Kwabena Oppong',       'gender' => 'male',   'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Efua Asiedu',          'gender' => 'female', 'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Nana Kwame Takyi',     'gender' => 'male',   'program' => 'General Science', 'status' => 'Day'],
            ['name' => 'Adwoa Quaye',          'gender' => 'female', 'program' => 'General Science', 'status' => 'Boarding'],
            ['name' => 'Ebo Hayford',          'gender' => 'male',   'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Akua Ofori',           'gender' => 'female', 'program' => 'Business',        'status' => 'Day'],
            ['name' => 'Kojo Antwi',           'gender' => 'male',   'program' => 'Business',        'status' => 'Day'],
            ['name' => 'Esi Gyamfi',           'gender' => 'female', 'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Kweku Acheampong',     'gender' => 'male',   'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Maame Serwaa Boateng', 'gender' => 'female', 'program' => 'Business',        'status' => 'Day'],
            ['name' => 'Fiifi Mensah',         'gender' => 'male',   'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Abena Appiah',         'gender' => 'female', 'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Kwame Asare Bediako',  'gender' => 'male',   'program' => 'Business',        'status' => 'Day'],
            ['name' => 'Ama Osei Agyemang',    'gender' => 'female', 'program' => 'Business',        'status' => 'Boarding'],
            ['name' => 'Nana Yaw Darko',       'gender' => 'male',   'program' => 'General Arts',    'status' => 'Day'],
            ['name' => 'Adwoa Amoah',          'gender' => 'female', 'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Kwabena Frimpon',      'gender' => 'male',   'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Esi Owusu Baah',       'gender' => 'female', 'program' => 'General Arts',    'status' => 'Day'],
            ['name' => 'Kofi Baffour Awuah',   'gender' => 'male',   'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Akosua Bonsu',         'gender' => 'female', 'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Yaw Peasah Osei',      'gender' => 'male',   'program' => 'General Arts',    'status' => 'Day'],
            ['name' => 'Abena Wiredu',         'gender' => 'female', 'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Kojo Nsiah',           'gender' => 'male',   'program' => 'General Arts',    'status' => 'Boarding'],
            ['name' => 'Ama Boakyewa',         'gender' => 'female', 'program' => 'General Arts',    'status' => 'Day'],
        ];

        foreach ($studentsData as $i => $sd) {
            $indexNum = sprintf('GHSHS/%d/%05d', date('Y'), $i + 1);

            $houseId = null;
            if ($sd['status'] === 'Boarding') {
                $genderHouses = $houses[$sd['gender']] ?? [];
                if (!empty($genderHouses)) {
                    $house = $genderHouses[$i % count($genderHouses)];
                    $houseId = $house->id;
                    DB::table('houses')->where('id', $houseId)->increment('current_count');
                }
            }

            $username    = strtolower(str_replace('/', '_', $indexNum));
            $studentUser = User::firstOrCreate(['username' => $username], [
                'name'      => $sd['name'],
                'email'     => $username . '@student.ghshs.edu.gh',
                'school_id' => $schoolId,
                'password'  => Hash::make('student123'),
                'is_active' => true,
            ]);
            $studentUser->syncRoles(['student']);

            $this->upsert('students',
                ['index_number' => $indexNum, 'school_id' => $schoolId],
                [
                    'user_id'          => $studentUser->id,
                    'full_name'        => strtoupper($sd['name']),
                    'gender_id'        => \App\Models\Gender::idFrom($sd['gender']),
                    'date_of_birth'    => '2008-' . str_pad(($i % 12) + 1, 2, '0', STR_PAD_LEFT) . '-15',
                    'contact'          => '020' . str_pad(1000000 + $i, 7, '0', STR_PAD_LEFT),
                    'status'           => $sd['status'],
                    'program_id'       => $resolveProgram($sd['program']),
                    'class_id'         => $shs1->id,
                    'stream_id'        => null,
                    'house_id'         => $houseId,
                    'academic_year_id' => $year->id,
                    'region'           => 'Ashanti',
                    'district'         => 'Kumasi Metropolitan',
                    'place_of_birth'   => 'Kumasi',
                    'nationality'      => 'Ghanaian',
                    'religion'         => 'Christian',
                    'admission_status' => 'form_pending',
                    'is_active'        => true,
                ]
            );
        }

        $this->command->info('✅ Sample data seeded: 30 students, 8 staff, 4 houses, 15 subjects.');
        $this->command->newLine();
        $this->command->table(
            ['Role', 'Email / Username', 'Password'],
            [
                ['super_admin',  'super@erp.edu.gh',       'superpassword'],
                ['school_admin', 'admin@ghshs.edu.gh',      'password'],
                ['headmaster',   'headmaster@ghshs.edu.gh', 'password'],
                ['student',      'ghshs_2024_00001',        'student123'],
            ]
        );
    }
}
