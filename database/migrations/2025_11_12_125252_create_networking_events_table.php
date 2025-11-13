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
        Schema::create('networking_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->string('event_name');
            $table->date('event_date');
            $table->string('location')->nullable();
            $table->integer('contacts_made')->default(0);
            $table->integer('leads_generated')->default(0);
            $table->text('notes')->nullable();
            $table->decimal('time_invested_hours', 5, 2)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('networking_events');
    }
};
