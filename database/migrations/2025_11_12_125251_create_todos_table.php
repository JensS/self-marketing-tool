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
        Schema::create('todos', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->enum('source_type', ['user', 'ai']);
            $table->foreignId('source_insight_id')->nullable()->constrained('ai_insights')->onDelete('set null');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('category', [
                'content_creation',
                'platform_optimization',
                'competitor_research',
                'lead_followup',
                'networking',
                'portfolio_update',
                'client_maintenance',
                'learning',
                'strategy',
                'other'
            ]);
            $table->enum('priority', ['low', 'medium', 'high']);
            $table->enum('status', ['todo', 'in_progress', 'done', 'dismissed']);
            $table->text('dismissal_reason')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'status', 'due_date'], 'idx_todos_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('todos');
    }
};
