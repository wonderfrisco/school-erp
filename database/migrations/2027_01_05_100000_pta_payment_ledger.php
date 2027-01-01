<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Every PTA payment becomes a record (office ones too, not only online):
 * with a receipt number, who took it, the bills it paid (allocations) and,
 * if it was a mistake, who reversed it and why. A money log keeps every
 * action on PTA money; instalment plans split a parent's balance into dated
 * parts; a treasurer role can take payments without managing the PTA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pta_due_payments', function (Blueprint $table) {
            $table->string('method', 20)->nullable()->after('gateway');           // cash, momo, bank, cheque, online
            $table->foreignId('recorded_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('note', 150)->nullable()->after('receipt_number');
            $table->timestamp('reversed_at')->nullable()->after('paid_at');
            $table->foreignId('reversed_by')->nullable()->after('reversed_at')->constrained('users')->nullOnDelete();
            $table->string('reverse_reason', 150)->nullable()->after('reversed_by');
        });

        Schema::create('pta_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('pta_due_payments')->cascadeOnDelete();
            $table->foreignId('due_id')->constrained('pta_dues')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamps();
            $table->index('due_id');
        });

        Schema::create('pta_money_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();     // who did it (null: a parent online or the system)
            $table->string('action', 30);
            $table->foreignId('member_id')->nullable()->constrained('pta_members')->nullOnDelete();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('subject', 200);
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'created_at']);
            $table->index(['school_id', 'action']);
        });

        Schema::create('pta_instalment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('pta_members')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total', 10, 2);
            $table->decimal('credited_at_start', 10, 2)->default(0);   // paid + waived on the member's bills when the plan began
            $table->string('note', 150)->nullable();
            $table->boolean('remind')->default(true);
            $table->string('status', 12)->default('active');           // active, done, cancelled
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });

        Schema::create('pta_instalments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('pta_instalment_plans')->cascadeOnDelete();
            $table->date('due_date');
            $table->decimal('amount', 10, 2);
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->index('due_date');
        });

        // Bills already paid at the office before payments had records: one record each, so they can be reversed and have a receipt.
        $now = now();
        DB::table('pta_dues')->where('paid_amount', '>', 0)->orderBy('id')->each(function ($d) use ($now) {
            $id = DB::table('pta_due_payments')->insertGetId([
                'school_id' => $d->school_id, 'member_id' => $d->member_id, 'reference' => 'OFFICE-OLD-'.$d->id,
                'amount' => $d->paid_amount, 'applied_amount' => $d->paid_amount, 'gateway' => 'office', 'method' => $d->payment_method === 'online' ? 'online' : 'cash',
                'status' => 'success', 'note' => 'Recorded before receipts were numbered', 'paid_at' => $d->payment_date ?? $d->updated_at,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('pta_due_payments')->where('id', $id)->update(['receipt_number' => 'PTAR-'.date('Y').'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT)]);
            DB::table('pta_payment_allocations')->insert(['payment_id' => $id, 'due_id' => $d->id, 'amount' => $d->paid_amount, 'created_at' => $now, 'updated_at' => $now]);
        });

        // Treasurer: take PTA payments and see Finance, without managing the PTA
        $perm = Permission::firstOrCreate(['name' => 'collect_pta_dues', 'guard_name' => 'web']);
        $view = Permission::firstOrCreate(['name' => 'view_pta', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'pta_treasurer', 'guard_name' => 'web'])->givePermissionTo([$perm, $view]);
        foreach (['super_admin', 'school_admin', 'headmaster', 'pta'] as $name) {
            Role::where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($perm);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'pta_treasurer')->delete();
        Permission::where('name', 'collect_pta_dues')->delete();
        Schema::dropIfExists('pta_instalments');
        Schema::dropIfExists('pta_instalment_plans');
        Schema::dropIfExists('pta_money_log');
        Schema::dropIfExists('pta_payment_allocations');
        Schema::table('pta_due_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropConstrainedForeignId('reversed_by');
            $table->dropColumn(['method', 'note', 'reversed_at', 'reverse_reason']);
        });
    }
};
