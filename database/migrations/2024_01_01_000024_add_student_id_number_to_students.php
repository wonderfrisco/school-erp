<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'student_id_number')) {
                $table->string('student_id_number', 30)->nullable()->unique()->after('student_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'student_id_number')) {
                $table->dropUnique(['student_id_number']);
                $table->dropColumn('student_id_number');
            }
        });
    }
};
