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
        Schema::create('content_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained()->onDelete('cascade');
            $table->string('external_id');
            $table->enum('type', ['post', 'reel', 'story', 'video', 'article', 'email']);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->enum('target_audience', ['clients', 'peers', 'fans', 'mixed'])->nullable();
            $table->enum('call_to_action', ['none', 'portfolio_visit', 'contact', 'email_signup'])->nullable();
            $table->enum('business_goal', ['brand_awareness', 'lead_generation', 'positioning', 'education'])->nullable();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->index('published_at', 'idx_content_published');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_items');
    }
};
