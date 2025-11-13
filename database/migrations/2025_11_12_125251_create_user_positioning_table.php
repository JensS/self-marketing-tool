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
        Schema::create('user_positioning', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->json('ideal_client_profile');
            $table->json('ideal_project_types');
            $table->text('current_positioning_statement')->nullable();
            $table->text('desired_positioning_statement')->nullable();
            $table->json('time_availability_per_platform')->nullable();
            $table->json('business_goals_current_quarter')->nullable();
            $table->timestamp('updated_at');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_positioning');
    }
};
