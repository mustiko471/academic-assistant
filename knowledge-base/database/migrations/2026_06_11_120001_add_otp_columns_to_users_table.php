<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('registration_source', 50)->default('filament')->after('is_active');
            $table->string('otp_code_hash', 64)->nullable()->after('registration_source');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code_hash');
            $table->timestamp('otp_sent_at')->nullable()->after('otp_expires_at');
            $table->index(['registration_source'], 'users_registration_source_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_registration_source_index');
            $table->dropColumn([
                'registration_source',
                'otp_code_hash',
                'otp_expires_at',
                'otp_sent_at',
            ]);
        });
    }
};
