<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'classes_school_name_unique');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'subjects_school_name_unique');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'departments_school_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('classes',     fn(Blueprint $t) => $t->dropUnique('classes_school_name_unique'));
        Schema::table('subjects',    fn(Blueprint $t) => $t->dropUnique('subjects_school_name_unique'));
        Schema::table('departments', fn(Blueprint $t) => $t->dropUnique('departments_school_name_unique'));
    }
};
