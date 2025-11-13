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
        Schema::create('competitor_content', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->onDelete('cascade');
            $table->string('external_id');
            $table->enum('type', ['post', 'reel', 'video']);
            $table->text('description')->nullable();
            $table->string('url');
            $table->string('thumbnail_url')->nullable();
            $table->decimal('engagement_rate', 5, 2)->nullable();
            $table->bigInteger('likes')->nullable();
            $table->bigInteger('comments')->nullable();
            $table->bigInteger('views')->nullable();
            $table->timestamp('published_at');
            $table->timestamp('analyzed_at')->nullable();
            $table->json('ai_insights')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competitor_content');
    }
};
