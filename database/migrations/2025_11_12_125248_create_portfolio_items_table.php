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
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->string('project_title');
            $table->string('client_name')->nullable();
            $table->boolean('is_client_anonymous')->default(false);
            $table->enum('category', [
                'commercial',
                'documentary',
                'branded_content',
                'music_video',
                'corporate',
                'personal_project',
                'other'
            ]);
            $table->text('description')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('hero_image_url')->nullable();
            $table->string('vimeo_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('website_url')->nullable();
            $table->json('awards_received')->nullable();
            $table->json('press_mentions')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->decimal('production_cost', 10, 2)->nullable();
            $table->date('published_at');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
    }
};
