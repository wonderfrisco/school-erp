<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // School gender type: affects house gender options
            if (!Schema::hasColumn('schools', 'school_gender'))
                $table->enum('school_gender', ['mixed', 'male', 'female'])->default('mixed')->after('housing_mode');

            // School boarding status: affects house types shown
            if (!Schema::hasColumn('schools', 'school_status'))
                $table->enum('school_status', ['mixed', 'day', 'boarding'])->after('school_gender');

            // Head signature stored separately for PDF use
            if (!Schema::hasColumn('schools', 'head_signature'))
                $table->string('head_signature')->nullable()->after('headmaster_signature');
        });

        // Houses: add type (day/boarding) if not present
        Schema::table('houses', function (Blueprint $table) {
            if (!Schema::hasColumn('houses', 'type'))
                $table->enum('type', ['day', 'boarding', 'mixed'])->default('mixed')->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            foreach (['school_gender', 'school_status', 'head_signature'] as $col)
                if (Schema::hasColumn('schools', $col)) $table->dropColumn($col);
        });
        Schema::table('houses', function (Blueprint $table) {
            if (Schema::hasColumn('houses', 'type')) $table->dropColumn('type');
        });
    }
};
