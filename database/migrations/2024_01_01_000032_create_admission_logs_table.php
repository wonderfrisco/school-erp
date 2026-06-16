<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admission_logs')) {
            Schema::create('admission_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->string('event', 80); // e.g. form_submitted, doc_approved, admitted
                $table->text('description')->nullable();
                $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['student_id','created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_logs');
    }
};
