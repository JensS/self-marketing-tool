<?php

namespace App\Jobs;

use App\Models\Platform;
use App\Services\Instagram\InstagramScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Sync Instagram Data Job
 *
 * Syncs Instagram data for all active Instagram platforms (if scraper is enabled).
 *
 * ⚠️  WARNING: Instagram scraper violates Instagram ToS and can result in account bans!
 *
 * This job:
 * - Only runs if INSTAGRAM_SCRAPER_ENABLED=true
 * - Auto-disables on rate limiting
 * - Logs warnings prominently
 * - Handles errors gracefully
 *
 * RECOMMENDED: Use CSV import instead (InstagramCsvImporter)
 *
 * Scheduled: Daily at 3 AM (if enabled)
 */
class SyncInstagramDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 2; // Only 2 tries for Instagram (to avoid bans)

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array
     */
    public $backoff = [300]; // 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(InstagramScraperService $instagramService): void
    {
        Log::info('Starting Instagram data sync job');

        try {
            // Check if scraper is enabled
            if (!$instagramService->checkIfEnabled()) {
                Log::info('Instagram scraper is disabled - skipping sync');
                return;
            }

            // Check if scraper was auto-disabled due to rate limiting
            if (Cache::has('instagram_scraper_auto_disabled')) {
                Log::warning('Instagram scraper was auto-disabled due to rate limiting - skipping sync');
                return;
            }

            Log::warning('⚠️  Instagram scraper is running - this violates Instagram ToS and may result in account ban!');
            Log::warning('⚠️  Consider using CSV import instead (safe method)');

            // Find all active Instagram platforms
            $platforms = Platform::where('type', 'instagram')
                ->where('is_active', true)
                ->get();

            if ($platforms->isEmpty()) {
                Log::info('No active Instagram platforms found');
                return;
            }

            $successCount = 0;
            $failureCount = 0;

            foreach ($platforms as $platform) {
                try {
                    Log::info('Syncing Instagram platform', [
                        'platform_id' => $platform->id,
                        'user_id' => $platform->user_id,
                    ]);

                    // Update platform sync status
                    $platform->update([
                        'last_sync_status' => 'syncing',
                        'sync_error_message' => null,
                    ]);

                    // Sync platform data using InstagramScraperService
                    $result = $instagramService->syncOwnAccountData();

                    if ($result === null) {
                        Log::info('Instagram scraper returned null - likely disabled or not configured');
                        continue;
                    }

                    $successCount++;

                    // Update platform sync status
                    $platform->update([
                        'last_synced_at' => now(),
                        'last_sync_status' => 'success',
                    ]);

                    Log::info('Instagram platform synced successfully', [
                        'platform_id' => $platform->id,
                        'result' => $result,
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    // Update platform sync status
                    $platform->update([
                        'last_sync_status' => 'failed',
                        'sync_error_message' => $e->getMessage(),
                    ]);

                    Log::error('Failed to sync Instagram platform', [
                        'platform_id' => $platform->id,
                        'user_id' => $platform->user_id,
                        'error' => $e->getMessage(),
                    ]);

                    // Check if rate limited
                    if (str_contains(strtolower($e->getMessage()), 'rate limit') ||
                        str_contains(strtolower($e->getMessage()), 'too many requests') ||
                        str_contains(strtolower($e->getMessage()), 'challenge_required')) {

                        Log::critical('⚠️  Instagram rate limiting detected! Auto-disabling scraper for 24 hours');

                        // Auto-disable for 24 hours
                        Cache::put('instagram_scraper_auto_disabled', true, now()->addHours(24));

                        // Stop processing more platforms
                        break;
                    }

                    // Continue to next platform
                    continue;
                }

                // Rate limiting: Sleep between platforms to be conservative
                if ($platforms->count() > 1) {
                    Log::info('Sleeping 10 seconds before next Instagram platform...');
                    sleep(10);
                }
            }

            Log::info('Instagram data sync job completed', [
                'total_platforms' => $platforms->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
            ]);

        } catch (Exception $e) {
            Log::error('Instagram data sync job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Don't throw exception - we don't want to stop the queue
            // Just log the error and mark job as handled
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::critical('Instagram data sync job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);

        // Auto-disable scraper on repeated failures
        Cache::put('instagram_scraper_auto_disabled', true, now()->addHours(24));

        Log::critical('⚠️  Instagram scraper has been auto-disabled for 24 hours');
    }
}
