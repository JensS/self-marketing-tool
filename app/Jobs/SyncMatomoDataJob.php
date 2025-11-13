<?php

namespace App\Jobs;

use App\Models\Platform;
use App\Services\Matomo\MatomoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SyncMatomoDataJob implements ShouldQueue
{
    use Queueable;

    protected int $platformId;
    protected ?string $dateFrom;
    protected ?string $dateTo;

    /**
     * Create a new job instance.
     *
     * @param int $platformId
     * @param string|null $dateFrom Date in YYYY-MM-DD format (defaults to 30 days ago)
     * @param string|null $dateTo Date in YYYY-MM-DD format (defaults to today)
     */
    public function __construct(int $platformId, ?string $dateFrom = null, ?string $dateTo = null)
    {
        $this->platformId = $platformId;
        $this->dateFrom = $dateFrom ?? Carbon::now()->subDays(30)->toDateString();
        $this->dateTo = $dateTo ?? Carbon::now()->toDateString();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $platform = Platform::find($this->platformId);

        if (!$platform) {
            Log::error("Platform not found for Matomo sync: {$this->platformId}");
            return;
        }

        try {
            Log::info("Starting Matomo sync for platform {$platform->id} ({$platform->name})");

            // Update status to syncing
            $platform->update([
                'last_sync_status' => 'syncing',
                'sync_error_message' => null,
            ]);

            // Initialize Matomo service
            $matomoService = new MatomoService($platform);

            // Sync data
            $result = $matomoService->syncData($this->dateFrom, $this->dateTo);

            if ($result['success']) {
                // Update platform sync status
                $platform->update([
                    'last_sync_status' => 'success',
                    'last_synced_at' => now(),
                    'sync_error_message' => null,
                ]);

                Log::info("Matomo sync successful for platform {$platform->id}: {$result['metrics_created']} metrics created");
            } else {
                // Update platform sync status to failed
                $platform->update([
                    'last_sync_status' => 'failed',
                    'sync_error_message' => $result['message'],
                ]);

                Log::error("Matomo sync failed for platform {$platform->id}: {$result['message']}");
            }

        } catch (\Exception $e) {
            // Update platform sync status to error
            $platform->update([
                'last_sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error("Matomo sync exception for platform {$platform->id}: " . $e->getMessage());
            throw $e;
        }
    }
}
