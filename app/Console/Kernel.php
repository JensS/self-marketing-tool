<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;
use App\Jobs\SyncYouTubeDataJob;
use App\Jobs\SyncInstagramDataJob;
use App\Jobs\GenerateAITodosJob;
use App\Jobs\WeeklyAIAnalysisJob;
use App\Jobs\GenerateWeeklyReportJob;
use App\Jobs\SyncCompetitorDataJob;
use App\Jobs\GenerateMonthlyReportJob;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * This schedule defines when background jobs run:
     * - Hourly: Time-sensitive checks (high-priority notifications)
     * - Daily at 3 AM: YouTube sync, Instagram sync (if enabled), daily todos
     * - Weekly Monday 6 AM: Weekly report, weekly AI analysis, competitor sync
     * - Monthly 1st at 6 AM: Monthly report, monthly trends, archive old metrics
     */
    protected function schedule(Schedule $schedule): void
    {
        // ============================================
        // HOURLY - Time-sensitive checks
        // ============================================
        $schedule->call(function () {
            // Check for high-priority AI insights
            // Send urgent notifications
            // This is a placeholder for future notification system
            \Log::info('Hourly check executed - checking for high-priority notifications');

            // TODO: Implement notification checking logic:
            // - Check for overdue leads (> 24 hours with no contact)
            // - Check for high-priority AI insights
            // - Send push notifications or emails if configured
        })->hourly()
          ->name('hourly-priority-checks')
          ->withoutOverlapping()
          ->onOneServer();

        // ============================================
        // DAILY at 3 AM (user timezone)
        // ============================================
        $schedule->job(new SyncYouTubeDataJob())
            ->dailyAt('03:00')
            ->name('sync-youtube-data')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('YouTube data sync completed successfully');
            })
            ->onFailure(function () {
                \Log::error('YouTube data sync failed');
            });

        // Instagram sync - ONLY if enabled AND not auto-disabled
        $schedule->job(new SyncInstagramDataJob())
            ->dailyAt('03:00')
            ->name('sync-instagram-data')
            ->when(function () {
                // Only run if:
                // 1. Instagram scraper is enabled in config
                // 2. Scraper has not been auto-disabled due to rate limiting
                $enabled = config('instagram-scraper.enabled', false);
                $autoDisabled = Cache::has('instagram_scraper_auto_disabled');

                if ($autoDisabled) {
                    \Log::warning('Instagram scraper is auto-disabled - skipping scheduled sync');
                }

                return $enabled && !$autoDisabled;
            })
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Instagram data sync completed successfully');
            })
            ->onFailure(function () {
                \Log::error('Instagram data sync failed');
            });

        // Generate daily AI todos
        $schedule->job(new GenerateAITodosJob())
            ->dailyAt('03:00')
            ->name('generate-daily-ai-todos')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Daily AI todos generated successfully');
            })
            ->onFailure(function () {
                \Log::error('Daily AI todos generation failed');
            });

        // ============================================
        // WEEKLY - Monday 6 AM
        // ============================================
        $schedule->job(new GenerateWeeklyReportJob())
            ->weeklyOn(1, '06:00') // Monday at 6 AM
            ->name('generate-weekly-report')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Weekly report generated successfully');
            })
            ->onFailure(function () {
                \Log::error('Weekly report generation failed');
            });

        // Run comprehensive AI analysis
        $schedule->job(new WeeklyAIAnalysisJob())
            ->weeklyOn(1, '06:00') // Monday at 6 AM
            ->name('weekly-ai-analysis')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Weekly AI analysis completed successfully');
            })
            ->onFailure(function () {
                \Log::error('Weekly AI analysis failed');
            });

        // Competitor data sync
        $schedule->job(new SyncCompetitorDataJob())
            ->weeklyOn(1, '06:00') // Monday at 6 AM
            ->name('sync-competitor-data')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Competitor data sync completed successfully');
            })
            ->onFailure(function () {
                \Log::error('Competitor data sync failed');
            });

        // Send weekly digest email (placeholder for future implementation)
        $schedule->call(function () {
            \Log::info('Weekly digest email would be sent here (not yet implemented)');

            // TODO: Implement weekly digest email:
            // - Compile weekly report summary
            // - Include top insights and todos
            // - Send via configured mail driver
        })->weeklyOn(1, '06:00')
          ->name('send-weekly-digest')
          ->withoutOverlapping()
          ->onOneServer();

        // ============================================
        // MONTHLY - 1st of month, 6 AM
        // ============================================
        $schedule->job(new GenerateMonthlyReportJob())
            ->monthlyOn(1, '06:00') // 1st of month at 6 AM
            ->name('generate-monthly-report')
            ->withoutOverlapping()
            ->onOneServer()
            ->onSuccess(function () {
                \Log::info('Monthly report generated successfully');
            })
            ->onFailure(function () {
                \Log::error('Monthly report generation failed');
            });

        // Calculate monthly trends (placeholder for future implementation)
        $schedule->call(function () {
            \Log::info('Monthly trends calculation would run here (not yet implemented)');

            // TODO: Implement monthly trends:
            // - Calculate month-over-month growth rates
            // - Identify trending content types
            // - Analyze seasonal patterns
            // - Store in metrics or trends table
        })->monthlyOn(1, '06:00')
          ->name('calculate-monthly-trends')
          ->withoutOverlapping()
          ->onOneServer();

        // Archive old detailed metrics (placeholder for future implementation)
        $schedule->call(function () {
            \Log::info('Archiving old metrics would run here (not yet implemented)');

            // TODO: Implement metrics archival:
            // - Move metrics older than 90 days to archive table
            // - Keep summary data but remove detailed entries
            // - Optimize database performance
        })->monthlyOn(1, '06:00')
          ->name('archive-old-metrics')
          ->withoutOverlapping()
          ->onOneServer();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
