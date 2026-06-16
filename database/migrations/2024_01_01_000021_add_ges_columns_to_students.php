<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'exam_year'))
                $table->unsignedSmallInteger('exam_year')->nullable();
            if (!Schema::hasColumn('students', 'placed_program'))
                $table->string('placed_program')->nullable();
            if (!Schema::hasColumn('students', 'previous_school') && !Schema::hasColumn('students', 'basic_school'))
                $table->string('previous_school')->nullable();
            if (!Schema::hasColumn('students', 'region_name'))
                $table->string('region_name')->nullable();
            if (!Schema::hasColumn('students', 'district_name'))
                $table->string('district_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            foreach (['exam_year','placed_program','region_name','district_name'] as $col)
                if (Schema::hasColumn('students', $col)) $table->dropColumn($col);
        });
    }
};
