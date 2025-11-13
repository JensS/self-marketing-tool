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
        Schema::create('portfolio_item_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')->constrained()->onDelete('cascade');
            $table->bigInteger('views')->default(0);
            $table->integer('inquiries_generated')->default(0);
            $table->integer('projects_won')->default(0);
            $table->decimal('total_value_attributed', 10, 2)->default(0);
            $table->timestamp('last_updated');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_item_metrics');
    }
};
