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
            $table->string('avatar')
                ->nullable()
                ->after('remember_token');
            $table->boolean('is_active')
                ->default(true)
                ->after('avatar');
            $table->unsignedBigInteger('created_by')
                ->nullable()
                ->after('created_at');
            $table->unsignedBigInteger('updated_by')
                ->nullable()
                ->after('updated_at');
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')
                ->nullable()
                ->after('deleted_at');
            $table->index(['is_active'], 'users_is_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_is_active_index');
            $table->dropColumn([
                'avatar',
                'is_active',
                'created_by',
                'updated_by',
                'deleted_by',
            ]);
        });
    }
};
