<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->softDeletes()->after('updated_at');
            $table->string('revoked_reason')->nullable()->after('deleted_at');
            $table->unsignedBigInteger('revoked_by')->nullable()->after('revoked_reason');
        });

        Schema::table('transcripts', function (Blueprint $table) {
            $table->softDeletes()->after('updated_at');
            $table->string('revoked_reason')->nullable()->after('deleted_at');
            $table->unsignedBigInteger('revoked_by')->nullable()->after('revoked_reason');
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['revoked_reason', 'revoked_by']);
        });
        Schema::table('transcripts', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['revoked_reason', 'revoked_by']);
        });
    }
};
