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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->foreignId('lead_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('client_relationship_id')->nullable()->constrained()->onDelete('set null');
            $table->string('name');
            $table->string('client_name');
            $table->enum('project_type', [
                'commercial',
                'documentary',
                'branded_content',
                'music_video',
                'corporate',
                'event',
                'other'
            ]);
            $table->decimal('value', 10, 2);
            $table->boolean('is_repeat_client')->default(false);
            $table->string('referral_source')->nullable();
            $table->string('marketing_source')->nullable();
            $table->enum('status', ['active', 'completed', 'cancelled']);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
