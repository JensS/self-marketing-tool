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
        Schema::create('award_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->foreignId('portfolio_item_id')->nullable()->constrained()->onDelete('set null');
            $table->string('award_name');
            $table->string('category')->nullable();
            $table->date('submission_date');
            $table->decimal('submission_fee', 10, 2);
            $table->enum('status', ['submitted', 'shortlisted', 'finalist', 'won', 'lost']);
            $table->date('result_date')->nullable();
            $table->text('publicity_value')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('award_submissions');
    }
};
