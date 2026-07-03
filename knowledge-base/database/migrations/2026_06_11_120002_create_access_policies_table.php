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
        Schema::create('c_access_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('guest_restricted_keywords')->nullable();
            $table->text('guest_notice')->nullable();
            $table->boolean('allow_guest_chat')->default(true);
            $table->boolean('enforce_guest_general_only')->default(true);
            $table->boolean('allow_guest_feedback')->default(false);
            $table->boolean('allow_guest_history')->default(false);
            $table->boolean('allow_guest_admission')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->index(['is_active'], 'access_policies_is_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('c_access_policies');
    }
};
