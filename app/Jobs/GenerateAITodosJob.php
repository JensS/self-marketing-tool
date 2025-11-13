<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AI\TodoGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Generate AI Todos Job
 *
 * Generates AI-suggested todos for all users based on their business data.
 *
 * This job:
 * - Runs for all users in the system
 * - Uses TodoGeneratorService to generate actionable todos
 * - Doesn't duplicate existing todos
 * - Logs insight count per user
 * - Handles errors gracefully per user
 *
 * Scheduled: Daily at 3 AM
 */
class GenerateAITodosJob implements ShouldQueue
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
    public function handle(TodoGeneratorService $todoGenerator): void
    {
        Log::info('Starting AI todos generation job');

        try {
            // Get all users
            $users = User::all();

            if ($users->isEmpty()) {
                Log::info('No users found to generate todos for');
                return;
            }

            $totalTodosGenerated = 0;
            $successCount = 0;
            $failureCount = 0;

            foreach ($users as $user) {
                try {
                    Log::info('Generating AI todos for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                    ]);

                    // Generate daily todos (for immediate attention)
                    $todos = $todoGenerator->generateDailyTodos($user);

                    $todosCount = count($todos);
                    $totalTodosGenerated += $todosCount;
                    $successCount++;

                    Log::info('AI todos generated successfully', [
                        'user_id' => $user->id,
                        'todos_generated' => $todosCount,
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    Log::error('Failed to generate AI todos for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'error' => $e->getMessage(),
                    ]);

                    // Continue to next user instead of failing entire job
                    continue;
                }
            }

            Log::info('AI todos generation job completed', [
                'total_users' => $users->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
                'total_todos_generated' => $totalTodosGenerated,
            ]);

        } catch (Exception $e) {
            Log::error('AI todos generation job failed', [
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
        Log::critical('AI todos generation job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
