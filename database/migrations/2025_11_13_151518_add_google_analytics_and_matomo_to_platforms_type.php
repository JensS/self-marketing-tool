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
        // Drop existing CHECK constraint on platforms.type
        DB::statement("ALTER TABLE platforms DROP CONSTRAINT IF EXISTS platforms_type_check");

        // Recreate with new platform types added (google_analytics, matomo)
        DB::statement("
            ALTER TABLE platforms ADD CONSTRAINT platforms_type_check
            CHECK (type IN (
                'instagram', 'youtube', 'linkedin', 'tiktok', 'website',
                'google_analytics', 'matomo', 'newsletter', 'crm', 'other'
            ))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the constraint with new types
        DB::statement("ALTER TABLE platforms DROP CONSTRAINT IF EXISTS platforms_type_check");

        // Recreate with original platform types only
        DB::statement("
            ALTER TABLE platforms ADD CONSTRAINT platforms_type_check
            CHECK (type IN (
                'instagram', 'youtube', 'linkedin', 'tiktok', 'website',
                'newsletter', 'crm', 'other'
            ))
        ");
    }
};
