<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'student_code'))
                $table->string('student_code')->nullable();
            if (!Schema::hasColumn('students', 'first_name'))
                $table->string('first_name')->nullable();
            if (!Schema::hasColumn('students', 'last_name'))
                $table->string('last_name')->nullable();
            if (!Schema::hasColumn('students', 'other_names'))
                $table->string('other_names')->nullable();
            if (!Schema::hasColumn('students', 'email'))
                $table->string('email')->nullable();
            if (!Schema::hasColumn('students', 'hometown'))
                $table->string('hometown')->nullable();
            if (!Schema::hasColumn('students', 'address'))
                $table->text('address')->nullable();
        });

        Schema::table('guardians', function (Blueprint $table) {
            if (!Schema::hasColumn('guardians', 'hometown'))
                $table->string('hometown')->nullable();
        });

        Schema::table('health_records', function (Blueprint $table) {
            if (!Schema::hasColumn('health_records', 'emergency_contact'))
                $table->string('emergency_contact', 20)->nullable();
            if (!Schema::hasColumn('health_records', 'medical_conditions'))
                $table->text('medical_conditions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            foreach (['student_code','first_name','last_name','other_names','email','hometown','address'] as $col)
                if (Schema::hasColumn('students', $col)) $table->dropColumn($col);
        });
        Schema::table('guardians', function (Blueprint $table) {
            if (Schema::hasColumn('guardians', 'hometown')) $table->dropColumn('hometown');
        });
        Schema::table('health_records', function (Blueprint $table) {
            foreach (['emergency_contact','medical_conditions'] as $col)
                if (Schema::hasColumn('health_records', $col)) $table->dropColumn($col);
        });
    }
};
