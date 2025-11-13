<?php

namespace App\Jobs;

use App\Models\Platform;
use App\Services\YouTube\YouTubeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Sync YouTube Data Job
 *
 * Syncs YouTube channel data for all active YouTube platforms.
 *
 * This job:
 * - Finds all active YouTube platforms
 * - Fetches channel stats and recent videos using YouTubeService
 * - Updates last_synced_at and sync_status
 * - Handles errors gracefully without stopping the queue
 *
 * Scheduled: Daily at 3 AM
 */
class SyncYouTubeDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array
     */
    public $backoff = [60, 300, 900]; // 1 min, 5 min, 15 min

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
    public function handle(YouTubeService $youtubeService): void
    {
        Log::info('Starting YouTube data sync job');

        try {
            // Find all active YouTube platforms
            $platforms = Platform::where('type', 'youtube')
                ->where('is_active', true)
                ->get();

            if ($platforms->isEmpty()) {
                Log::info('No active YouTube platforms found');
                return;
            }

            $successCount = 0;
            $failureCount = 0;

            foreach ($platforms as $platform) {
                try {
                    Log::info('Syncing YouTube platform', [
                        'platform_id' => $platform->id,
                        'user_id' => $platform->user_id,
                    ]);

                    // Sync platform data using YouTubeService
                    $result = $youtubeService->syncPlatformData($platform);

                    $successCount++;

                    Log::info('YouTube platform synced successfully', [
                        'platform_id' => $platform->id,
                        'metrics_created' => $result['metrics_created'],
                        'content_items_created' => $result['content_items_created'],
                        'videos_processed' => $result['videos_processed'],
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    Log::error('Failed to sync YouTube platform', [
                        'platform_id' => $platform->id,
                        'user_id' => $platform->user_id,
                        'error' => $e->getMessage(),
                    ]);

                    // Continue to next platform instead of failing entire job
                    continue;
                }
            }

            Log::info('YouTube data sync job completed', [
                'total_platforms' => $platforms->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
            ]);

        } catch (Exception $e) {
            Log::error('YouTube data sync job failed', [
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
        Log::critical('YouTube data sync job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
