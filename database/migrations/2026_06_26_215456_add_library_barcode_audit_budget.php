<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (!Schema::hasColumn('books', 'barcode')) {
                $table->string('barcode', 30)->nullable()->unique()->after('accession_number');
            }
        });

        Schema::create('library_stock_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->date('audit_date');
            $table->foreignId('conducted_by')->constrained('users');
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->unsignedInteger('total_expected')->default(0);
            $table->unsignedInteger('total_found')->default(0);
            $table->unsignedInteger('total_missing')->default(0);
            $table->unsignedInteger('total_damaged')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('library_stock_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('library_stock_audits')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedInteger('expected_quantity');
            $table->unsignedInteger('found_quantity')->nullable();
            $table->enum('condition', ['good', 'damaged', 'missing'])->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['audit_id', 'book_id']);
        });

        Schema::create('library_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->decimal('allocated_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_budgets');
        Schema::dropIfExists('library_stock_audit_items');
        Schema::dropIfExists('library_stock_audits');

        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'barcode')) $table->dropColumn('barcode');
        });
    }
};
