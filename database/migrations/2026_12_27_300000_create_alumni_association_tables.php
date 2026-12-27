<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Alumni module, Phase 3: year groups, association officers and dues.
 * Dues are paid into the association's own Paystack subaccount.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Extra details for a graduation year; members are simply alumni of that year.
        Schema::create('alumni_year_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('graduation_year', 4);
            $table->string('name', 100)->nullable();          // e.g. "Golden Class"
            $table->string('whatsapp_link')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'graduation_year']);
        });

        // graduation_year null = association-wide officer, otherwise a year group leader.
        Schema::create('alumni_officers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $table->string('position', 60);
            $table->string('graduation_year', 4)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'graduation_year']);
        });

        Schema::create('alumni_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->decimal('amount', 10, 2);
            $table->unsignedSmallInteger('period_year');        // the dues year, e.g. 2026
            $table->date('due_date')->nullable();
            $table->string('from_year', 4)->nullable();          // graduation years it applies to
            $table->string('to_year', 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
        });

        Schema::create('alumni_due_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_due_id')->constrained('alumni_dues')->cascadeOnDelete();
            $table->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $table->string('reference', 40)->nullable()->unique();   // online payments only
            $table->string('receipt_number', 40)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('method', 20);                            // online, cash, bank, momo
            $table->string('gateway', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('transaction_id')->nullable();
            $table->string('channel', 30)->nullable();
            $table->json('gateway_data')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['alumni_due_id', 'status']);
            $table->index(['alumni_id', 'status']);
        });

        $perm = Permission::firstOrCreate(['name' => 'manage_alumni_finance', 'guard_name' => 'web']);
        Role::where('guard_name', 'web')
            ->where(function ($q) {
                $q->whereIn('name', ['super_admin', 'school_admin'])
                  ->orWhereHas('permissions', fn ($p) => $p->where('name', 'manage_alumni'));
            })
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($perm));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_due_payments');
        Schema::dropIfExists('alumni_dues');
        Schema::dropIfExists('alumni_officers');
        Schema::dropIfExists('alumni_year_groups');

        Permission::where('name', 'manage_alumni_finance')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
