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
        Schema::table('platforms', function (Blueprint $table) {
            // Add sync_method column: 'api', 'csv', or 'scraping'
            // - api: Official API integration (YouTube, LinkedIn, etc.)
            // - csv: Manual CSV upload (Instagram safe method)
            // - scraping: Automated scraping (Instagram risky method)
            $table->enum('sync_method', ['api', 'csv', 'scraping'])->default('api')->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platforms', function (Blueprint $table) {
            $table->dropColumn('sync_method');
        });
    }
};
