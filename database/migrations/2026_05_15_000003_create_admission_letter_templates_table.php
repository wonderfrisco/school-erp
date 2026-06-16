<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admission_letter_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('salutation')->default('Dear Parent/Guardian,');
            $table->text('body');
            $table->string('closing')->default('Congratulations!');
            $table->timestamps();
            $table->unique('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_letter_templates');
    }
};
