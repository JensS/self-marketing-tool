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
        Schema::create('metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained()->onDelete('cascade');
            $table->enum('metric_type', [
                'impressions',
                'likes',
                'comments',
                'shares',
                'views',
                'subscribers',
                'followers',
                'clicks',
                'opens',
                'conversions',
                'profile_visits',
                'saves',
                'reach'
            ]);
            $table->bigInteger('value');
            $table->json('metadata')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['platform_id', 'metric_type', 'recorded_at'], 'idx_metrics_platform_type_recorded');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metrics');
    }
};
