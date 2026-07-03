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
        Schema::create('t_ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id')->index();
            $table->string('user_type')->nullable(); // guest, student
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('question');
            $table->longText('retrieved_context')->nullable();
            $table->longText('answer');
            $table->string('embedding_model')->nullable();
            $table->string('llm_model')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->integer('retrieved_documents')->default(0);
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->boolean('is_helpful')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_ai_conversations');
    }
};
