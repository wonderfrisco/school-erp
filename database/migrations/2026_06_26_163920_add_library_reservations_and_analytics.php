<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('status', ['waiting', 'ready', 'collected', 'expired', 'cancelled'])->default('waiting');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['book_id', 'status']);
            $table->index(['student_id', 'status']);
        });

        Schema::table('book_borrowings', function (Blueprint $table) {
            if (!Schema::hasColumn('book_borrowings', 'condition_at_issue')) {
                $table->enum('condition_at_issue', ['new', 'good', 'fair', 'damaged'])->default('good')->after('notes');
            }
            if (!Schema::hasColumn('book_borrowings', 'condition_at_return')) {
                $table->enum('condition_at_return', ['new', 'good', 'fair', 'damaged', 'lost'])->nullable()->after('condition_at_issue');
            }
        });

        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'accession_number')) {
                $table->string('accession_number', 30)->nullable()->after('isbn');
            }
            if (!Schema::hasColumn('books', 'acquisition_date')) {
                $table->date('acquisition_date')->nullable()->after('year_published');
            }
            if (!Schema::hasColumn('books', 'acquisition_cost')) {
                $table->decimal('acquisition_cost', 10, 2)->nullable()->after('acquisition_date');
            }
            if (!Schema::hasColumn('books', 'vendor')) {
                $table->string('vendor', 200)->nullable()->after('acquisition_cost');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reservations');

        Schema::table('book_borrowings', function (Blueprint $table) {
            foreach (['condition_at_issue', 'condition_at_return'] as $col) {
                if (Schema::hasColumn('book_borrowings', $col)) $table->dropColumn($col);
            }
        });

        Schema::table('books', function (Blueprint $table) {
            foreach (['accession_number', 'acquisition_date', 'acquisition_cost', 'vendor'] as $col) {
                if (Schema::hasColumn('books', $col)) $table->dropColumn($col);
            }
        });
    }
};
