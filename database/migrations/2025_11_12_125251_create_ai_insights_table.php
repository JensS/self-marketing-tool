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
        Schema::create('ai_insights', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->enum('insight_type', [
                'content_suggestion',
                'competitor_analysis',
                'performance_alert',
                'trend_detection',
                'optimization_tip',
                'positioning_alert',
                'business_opportunity'
            ]);
            $table->string('title');
            $table->text('description');
            $table->text('actionable_recommendation')->nullable();
            $table->json('data_snapshot');
            $table->enum('priority', ['low', 'medium', 'high']);
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['priority', 'is_read', 'created_at'], 'idx_insights_priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_insights');
    }
};
