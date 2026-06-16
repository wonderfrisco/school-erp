<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('stream_id')->nullable()->constrained('streams')->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->enum('status', ['enrolled', 'completed', 'transferred', 'withdrawn'])->default('enrolled');
            $table->date('enrolled_at');
            $table->date('left_at')->nullable();
            $table->timestamps();

            // One active enrolment per student per year
            $table->unique(['student_id', 'academic_year_id'], 'enrolments_student_year_unique');
            $table->index(['school_id', 'academic_year_id', 'class_id'], 'enrolments_school_year_class');
        });

        // Backfill from existing students that already have class + year assigned.
        // Chunked to avoid memory issues on large tables.
        DB::table('students')
            ->whereNotNull('class_id')
            ->whereNotNull('academic_year_id')
            ->select('id', 'school_id', 'class_id', 'stream_id', 'academic_year_id', 'created_at')
            ->orderBy('id')
            ->chunk(500, function ($students) {
                $now  = now();
                $rows = $students->map(fn($s) => [
                    'school_id'        => $s->school_id,
                    'student_id'       => $s->id,
                    'class_id'         => $s->class_id,
                    'stream_id'        => $s->stream_id,
                    'academic_year_id' => $s->academic_year_id,
                    'status'           => 'enrolled',
                    'enrolled_at'      => $s->created_at ?? $now,
                    'left_at'          => null,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ])->toArray();

                // insertOrIgnore handles any edge-case duplicates in legacy data
                DB::table('student_enrolments')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrolments');
    }
};
