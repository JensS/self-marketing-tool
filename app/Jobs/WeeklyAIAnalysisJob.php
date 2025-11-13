<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AI\InsightGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Weekly AI Analysis Job
 *
 * Generates comprehensive weekly AI insights for all users.
 *
 * This job:
 * - Analyzes the past week of business data for each user
 * - Uses InsightGeneratorService to generate AI insights
 * - Stores insights as AIInsight records in the database
 * - Focuses on business outcomes: leads, projects, revenue
 * - Handles errors gracefully per user
 *
 * Scheduled: Weekly on Monday at 6 AM
 */
class WeeklyAIAnalysisJob implements ShouldQueue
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
    public $backoff = [120, 600, 1800]; // 2 min, 10 min, 30 min

    /**
     * The maximum number of seconds the job can run.
     *
     * @var int
     */
    public $timeout = 300; // 5 minutes (AI calls can be slow)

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
    public function handle(InsightGeneratorService $insightGenerator): void
    {
        Log::info('Starting weekly AI analysis job');

        try {
            // Get all users
            $users = User::all();

            if ($users->isEmpty()) {
                Log::info('No users found to generate insights for');
                return;
            }

            $totalInsightsGenerated = 0;
            $successCount = 0;
            $failureCount = 0;

            foreach ($users as $user) {
                try {
                    Log::info('Generating weekly AI insights for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                    ]);

                    // Generate weekly insights using AI
                    $insights = $insightGenerator->generateWeeklyInsights($user);

                    $insightsCount = count($insights);
                    $totalInsightsGenerated += $insightsCount;
                    $successCount++;

                    Log::info('Weekly AI insights generated successfully', [
                        'user_id' => $user->id,
                        'insights_generated' => $insightsCount,
                    ]);

                    // Log insight types for debugging
                    $insightTypes = collect($insights)->pluck('insight_type')->toArray();
                    Log::debug('Insight types generated', [
                        'user_id' => $user->id,
                        'types' => $insightTypes,
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    Log::error('Failed to generate weekly AI insights for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'error' => $e->getMessage(),
                    ]);

                    // Continue to next user instead of failing entire job
                    continue;
                }

                // Rate limiting: Sleep between users to avoid AI API rate limits
                if ($users->count() > 1) {
                    Log::debug('Sleeping 2 seconds before next user AI analysis...');
                    sleep(2);
                }
            }

            Log::info('Weekly AI analysis job completed', [
                'total_users' => $users->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
                'total_insights_generated' => $totalInsightsGenerated,
            ]);

        } catch (Exception $e) {
            Log::error('Weekly AI analysis job failed', [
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
        Log::critical('Weekly AI analysis job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
