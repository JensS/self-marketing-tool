<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'syncing' status to the enum
        // PostgreSQL doesn't allow modifying enums directly, so we need to recreate the constraint
        DB::statement("ALTER TABLE platforms DROP CONSTRAINT IF EXISTS platforms_last_sync_status_check");
        DB::statement("ALTER TABLE platforms ADD CONSTRAINT platforms_last_sync_status_check CHECK (last_sync_status IN ('success', 'failed', 'pending', 'syncing'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE platforms DROP CONSTRAINT IF EXISTS platforms_last_sync_status_check");
        DB::statement("ALTER TABLE platforms ADD CONSTRAINT platforms_last_sync_status_check CHECK (last_sync_status IN ('success', 'failed', 'pending'))");
    }
};
