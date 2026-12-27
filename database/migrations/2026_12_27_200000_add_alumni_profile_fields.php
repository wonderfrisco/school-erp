<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni Phase 2: richer profiles, education history and privacy settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('program')->constrained('houses')->nullOnDelete();
            $table->string('employer')->nullable()->after('current_occupation');
            $table->string('job_title')->nullable()->after('employer');
            $table->string('industry', 60)->nullable()->after('job_title');
            $table->string('country', 80)->nullable()->after('current_location');
            $table->foreignId('region_id')->nullable()->after('country')->constrained('ghana_regions')->nullOnDelete();
            $table->string('linkedin_url')->nullable()->after('region_id');
            $table->string('bio', 500)->nullable()->after('linkedin_url');

            // Privacy: hidden from other alumni until they opt in, then field by field.
            $table->boolean('directory_visible')->default(false)->after('bio');
            $table->json('privacy')->nullable()->after('directory_visible');
            $table->timestamp('removal_requested_at')->nullable()->after('privacy');

            $table->index(['school_id', 'directory_visible', 'status']);
            $table->index(['school_id', 'industry']);
        });

        // House carried over from the student record.
        // Correlated subquery (not UPDATE … JOIN) so it runs on MySQL and SQLite alike.
        DB::table('alumni')
            ->whereNotNull('student_id')
            ->update(['house_id' => DB::raw('(select house_id from students where students.id = alumni.student_id)')]);

        Schema::create('alumni_education', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $table->string('institution');
            $table->string('course')->nullable();
            $table->string('level', 30);
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'alumni_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_education');

        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'directory_visible', 'status']);
            $table->dropIndex(['school_id', 'industry']);
            $table->dropConstrainedForeignId('house_id');
            $table->dropConstrainedForeignId('region_id');
            $table->dropColumn(['employer', 'job_title', 'industry', 'country', 'linkedin_url', 'bio',
                'directory_visible', 'privacy', 'removal_requested_at']);
        });
    }
};
