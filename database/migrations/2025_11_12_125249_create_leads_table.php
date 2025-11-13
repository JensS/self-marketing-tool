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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->foreignId('source_platform_id')->nullable()->constrained('platforms')->onDelete('set null');
            $table->foreignId('source_content_id')->nullable()->constrained('content_items')->onDelete('set null');
            $table->unsignedBigInteger('source_portfolio_item_id')->nullable(); // No FK constraint - portfolio_items created in same batch
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->enum('inquiry_type', ['project_inquiry', 'general_question', 'collaboration', 'other']);
            $table->enum('budget_range', ['under_5k', '5k_15k', '15k_30k', '30k_50k', '50k_plus', 'not_disclosed'])->nullable();
            $table->enum('status', ['inquiry', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost']);
            $table->integer('ideal_client_fit_score')->nullable();
            $table->decimal('value', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('status', 'idx_leads_status');
            $table->index('contacted_at', 'idx_leads_contacted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
