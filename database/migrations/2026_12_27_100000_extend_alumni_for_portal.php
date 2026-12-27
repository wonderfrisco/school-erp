<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni Phase 1: portal accounts, self sign-up and contact verification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            // enum(active, inactive) -> string so 'pending' sign-ups fit
            $table->string('status', 20)->default('active')->change();

            $table->string('signup_source', 20)->nullable()->after('status');   // graduation | self_signup | manual | import
            $table->timestamp('contact_verified_at')->nullable()->after('signup_source');
            $table->timestamp('consent_at')->nullable()->after('contact_verified_at');
            $table->timestamp('last_login_at')->nullable()->after('consent_at');
            $table->json('signup_details')->nullable()->after('last_login_at');  // pending sign-up data for admin review

            $table->index(['school_id', 'index_number']);
            $table->index(['school_id', 'student_id']);
        });

        DB::table('alumni')->whereNull('signup_source')->whereNotNull('student_id')->update(['signup_source' => 'graduation']);
        DB::table('alumni')->whereNull('signup_source')->update(['signup_source' => 'manual']);
    }

    public function down(): void
    {
        DB::table('alumni')->where('status', 'pending')->update(['status' => 'inactive']);

        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'index_number']);
            $table->dropIndex(['school_id', 'student_id']);
            $table->dropColumn(['signup_source', 'contact_verified_at', 'consent_at', 'last_login_at', 'signup_details']);
        });

        Schema::table('alumni', function (Blueprint $table) {
            $table->enum('status', ['active', 'inactive'])->default('active')->change();
        });
    }
};
