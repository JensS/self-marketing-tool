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
        Schema::create('client_relationships', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->string('client_name');
            $table->string('client_email')->nullable();
            $table->string('client_company')->nullable();
            $table->date('first_project_date');
            $table->date('last_project_date')->nullable();
            $table->integer('total_projects_count')->default(1);
            $table->decimal('total_value', 10, 2)->default(0);
            $table->integer('average_time_between_projects')->nullable();
            $table->integer('referrals_given_count')->default(0);
            $table->enum('relationship_status', ['active', 'dormant', 'inactive']);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('relationship_status', 'idx_client_relationships_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_relationships');
    }
};
