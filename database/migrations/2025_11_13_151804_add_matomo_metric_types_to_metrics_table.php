<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop existing CHECK constraint
        DB::statement("ALTER TABLE metrics DROP CONSTRAINT IF EXISTS metrics_metric_type_check");

        // Recreate with new Matomo metric types added
        DB::statement("
            ALTER TABLE metrics ADD CONSTRAINT metrics_metric_type_check
            CHECK (metric_type IN (
                'impressions',
                'likes',
                'comments',
                'shares',
                'views',
                'subscribers',
                'followers',
                'clicks',
                'opens',
                'conversions',
                'profile_visits',
                'saves',
                'reach',
                'engagement',
                'profile_views',
                'followers_gained',
                'link_clicks',
                'visits',
                'actions',
                'unique_visitors',
                'bounce_rate',
                'avg_time_on_site'
            ))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop modified constraint
        DB::statement("ALTER TABLE metrics DROP CONSTRAINT IF EXISTS metrics_metric_type_check");

        // Recreate constraint without Matomo types
        DB::statement("
            ALTER TABLE metrics ADD CONSTRAINT metrics_metric_type_check
            CHECK (metric_type IN (
                'impressions',
                'likes',
                'comments',
                'shares',
                'views',
                'subscribers',
                'followers',
                'clicks',
                'opens',
                'conversions',
                'profile_visits',
                'saves',
                'reach',
                'engagement',
                'profile_views',
                'followers_gained',
                'link_clicks'
            ))
        ");
    }
};
