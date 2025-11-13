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
        Schema::create('industry_trends', function (Blueprint $table) {
            $table->id();
            $table->enum('trend_type', [
                'visual_style',
                'format',
                'technology',
                'market_shift',
                'opportunity',
                'threat'
            ]);
            $table->string('title');
            $table->text('description');
            $table->string('source_url')->nullable();
            $table->integer('relevance_score')->nullable();
            $table->timestamp('detected_at');
            $table->boolean('is_dismissed')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('industry_trends');
    }
};
