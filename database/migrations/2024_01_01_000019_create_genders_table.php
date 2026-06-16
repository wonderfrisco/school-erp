<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Create genders lookup table ─────────────────────────
        Schema::create('genders', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->autoIncrement();
            $table->string('name', 20)->unique();
            $table->string('label', 30);
            $table->string('slug', 20)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('genders')->insert([
            ['id'=>1,'name'=>'male',   'label'=>'Male',   'slug'=>'male',   'is_active'=>1,'sort_order'=>1,'created_at'=>$now,'updated_at'=>$now],
            ['id'=>2,'name'=>'female', 'label'=>'Female', 'slug'=>'female', 'is_active'=>1,'sort_order'=>2,'created_at'=>$now,'updated_at'=>$now],
            ['id'=>3,'name'=>'mixed',  'label'=>'Mixed',  'slug'=>'mixed',  'is_active'=>1,'sort_order'=>3,'created_at'=>$now,'updated_at'=>$now],
            ['id'=>4,'name'=>'other',  'label'=>'Other',  'slug'=>'other',  'is_active'=>1,'sort_order'=>4,'created_at'=>$now,'updated_at'=>$now],
        ]);

        // ── 2. Add gender_id to students ─────────────────────────────
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedTinyInteger('gender_id')->nullable()->after('gender');
        });
        DB::statement('ALTER TABLE students ADD CONSTRAINT students_gender_id_foreign FOREIGN KEY (gender_id) REFERENCES genders(id) ON DELETE SET NULL');

        // ── 3. Add gender_id to staff ─────────────────────────────────
        Schema::table('staff', function (Blueprint $table) {
            $table->unsignedTinyInteger('gender_id')->nullable()->after('gender');
        });
        DB::statement('ALTER TABLE staff ADD CONSTRAINT staff_gender_id_foreign FOREIGN KEY (gender_id) REFERENCES genders(id) ON DELETE SET NULL');

        // ── 4. Add gender_id to houses ────────────────────────────────
        Schema::table('houses', function (Blueprint $table) {
            $table->unsignedTinyInteger('gender_id')->nullable()->after('gender');
        });
        DB::statement('ALTER TABLE houses ADD CONSTRAINT houses_gender_id_foreign FOREIGN KEY (gender_id) REFERENCES genders(id) ON DELETE SET NULL');

        // ── 5. Add gender_id to school_prospectus ────────────────────
        Schema::table('school_prospectus', function (Blueprint $table) {
            $table->unsignedTinyInteger('gender_id')->nullable()->after('boarding_type');
        });
        DB::statement('ALTER TABLE school_prospectus ADD CONSTRAINT sp_gender_id_foreign FOREIGN KEY (gender_id) REFERENCES genders(id) ON DELETE SET NULL');

        // ── 6. Drop old prospectus unique constraints (from mig 18) ──
        try {
            DB::statement('ALTER TABLE school_prospectus DROP INDEX prospectus_school_type_gender_unique');
        } catch (\Throwable) {}
        try {
            DB::statement('ALTER TABLE school_prospectus DROP INDEX prospectus_school_type_gid_unique');
        } catch (\Throwable) {}

        // Add new unique using gender_id
        DB::statement('ALTER TABLE school_prospectus ADD UNIQUE KEY sp_school_type_gender_unique (school_id, boarding_type, gender_id)');

        // ── 7. Backfill gender_id from existing gender strings ────────
        $map = ['male'=>1, 'female'=>2, 'mixed'=>3, 'other'=>4];
        foreach (['students','staff','houses','school_prospectus'] as $tbl) {
            $col = Schema::hasColumn($tbl, 'gender') ? 'gender' : null;
            if (!$col) continue;
            $rows = DB::table($tbl)->whereNotNull($col)->get(['id', $col]);
            foreach ($rows as $row) {
                $gid = $map[strtolower(trim($row->$col))] ?? null;
                if ($gid) DB::table($tbl)->where('id', $row->id)->update(['gender_id' => $gid]);
            }
        }
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE school_prospectus DROP INDEX sp_school_type_gender_unique');
        DB::statement('ALTER TABLE school_prospectus DROP FOREIGN KEY sp_gender_id_foreign');
        Schema::table('school_prospectus', fn($t) => $t->dropColumn('gender_id'));

        DB::statement('ALTER TABLE houses DROP FOREIGN KEY houses_gender_id_foreign');
        Schema::table('houses', fn($t) => $t->dropColumn('gender_id'));

        DB::statement('ALTER TABLE staff DROP FOREIGN KEY staff_gender_id_foreign');
        Schema::table('staff', fn($t) => $t->dropColumn('gender_id'));

        DB::statement('ALTER TABLE students DROP FOREIGN KEY students_gender_id_foreign');
        Schema::table('students', fn($t) => $t->dropColumn('gender_id'));

        Schema::dropIfExists('genders');
    }
};
