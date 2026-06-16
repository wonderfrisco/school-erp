<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Departments table
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->foreignId('hod_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'is_active']);
        });

        // 2. Add department_id + coordinator_id to subjects
        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('program')
                  ->constrained('departments')->nullOnDelete();
            $table->foreignId('coordinator_id')->nullable()->after('department_id')
                  ->constrained('users')->nullOnDelete();
        });

        // 3. Add department_id to staff (keeping old string column for safety during transition)
        Schema::table('staff', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('department')
                  ->constrained('departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropForeign(['coordinator_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn(['department_id', 'coordinator_id']);
        });

        Schema::dropIfExists('departments');
    }
};
