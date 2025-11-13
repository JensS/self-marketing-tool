<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Report;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;

/**
 * Generate Weekly Report Job
 *
 * Creates comprehensive weekly reports for all users.
 *
 * This job:
 * - Compiles data for the past 7 days
 * - Stores report as a Report record
 * - Includes: leads, projects, top content, portfolio performance
 * - Calculates key business metrics and trends
 * - Handles errors gracefully per user
 *
 * Scheduled: Weekly on Monday at 6 AM
 */
class GenerateWeeklyReportJob implements ShouldQueue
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
    public function handle(): void
    {
        Log::info('Starting weekly report generation job');

        try {
            // Get all users
            $users = User::all();

            if ($users->isEmpty()) {
                Log::info('No users found to generate reports for');
                return;
            }

            $successCount = 0;
            $failureCount = 0;

            foreach ($users as $user) {
                try {
                    Log::info('Generating weekly report for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                    ]);

                    // Generate report data
                    $reportData = $this->compileWeeklyData($user);

                    // Store report in database
                    $report = Report::create([
                        'user_id' => $user->id,
                        'type' => 'weekly',
                        'title' => 'Weekly Report - ' . now()->format('M d, Y'),
                        'date_from' => now()->subWeek()->startOfDay(),
                        'date_to' => now()->endOfDay(),
                        'data' => $reportData,
                        'generated_at' => now(),
                    ]);

                    $successCount++;

                    Log::info('Weekly report generated successfully', [
                        'user_id' => $user->id,
                        'report_id' => $report->id,
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    Log::error('Failed to generate weekly report for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'error' => $e->getMessage(),
                    ]);

                    // Continue to next user instead of failing entire job
                    continue;
                }
            }

            Log::info('Weekly report generation job completed', [
                'total_users' => $users->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
            ]);

        } catch (Exception $e) {
            Log::error('Weekly report generation job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Don't throw exception - we don't want to stop the queue
            // Just log the error and mark job as handled
        }
    }

    /**
     * Compile weekly data for the report.
     *
     * @param User $user User to compile data for
     * @return array Report data
     */
    protected function compileWeeklyData(User $user): array
    {
        $oneWeekAgo = now()->subWeek();
        $twoWeeksAgo = now()->subWeeks(2);

        // Lead metrics
        $leadsThisWeek = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneWeekAgo)
            ->count();

        $leadsLastWeek = Lead::where('user_id', $user->id)
            ->whereBetween('created_at', [$twoWeeksAgo, $oneWeekAgo])
            ->count();

        $leadsByStatus = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneWeekAgo)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $leadsBySource = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneWeekAgo)
            ->join('platforms', 'leads.source_platform_id', '=', 'platforms.id')
            ->selectRaw('platforms.type, COUNT(*) as count')
            ->groupBy('platforms.type')
            ->pluck('count', 'type')
            ->toArray();

        // Project metrics
        $projectsWonThisWeek = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('updated_at', '>=', $oneWeekAgo)
            ->count();

        $revenueThisWeek = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('updated_at', '>=', $oneWeekAgo)
            ->sum('value');

        $revenueLastWeek = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->whereBetween('updated_at', [$twoWeeksAgo, $oneWeekAgo])
            ->sum('value');

        // Content metrics
        $contentPublishedThisWeek = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->where('published_at', '>=', $oneWeekAgo)
            ->count();

        // Top performing content by leads
        $topContentByLeads = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->withCount(['leads' => function ($query) use ($oneWeekAgo) {
                $query->where('created_at', '>=', $oneWeekAgo);
            }])
            ->having('leads_count', '>', 0)
            ->orderBy('leads_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->type,
                    'leads_count' => $item->leads_count,
                    'platform' => $item->platform->type,
                    'published_at' => $item->published_at->format('M d, Y'),
                ];
            })
            ->toArray();

        // Portfolio performance
        $topPortfolioByInquiries = PortfolioItem::where('user_id', $user->id)
            ->withCount(['leads' => function ($query) use ($oneWeekAgo) {
                $query->where('created_at', '>=', $oneWeekAgo);
            }])
            ->having('leads_count', '>', 0)
            ->orderBy('leads_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->project_title,
                    'client' => $item->is_client_anonymous ? 'Confidential' : $item->client_name,
                    'leads_count' => $item->leads_count,
                    'category' => $item->category,
                ];
            })
            ->toArray();

        // Calculate conversion rate
        $totalLeadsThisMonth = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMonth())
            ->count();

        $convertedLeadsThisMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('created_at', '>=', now()->subMonth())
            ->count();

        $conversionRate = $totalLeadsThisMonth > 0
            ? round(($convertedLeadsThisMonth / $totalLeadsThisMonth) * 100, 1)
            : 0;

        // Pipeline value
        $pipelineValue = Lead::where('user_id', $user->id)
            ->whereIn('status', ['contacted', 'proposal', 'negotiation'])
            ->sum('estimated_value');

        return [
            'summary' => [
                'period' => [
                    'from' => $oneWeekAgo->format('M d, Y'),
                    'to' => now()->format('M d, Y'),
                ],
                'leads_this_week' => $leadsThisWeek,
                'leads_last_week' => $leadsLastWeek,
                'leads_change_percent' => $leadsLastWeek > 0
                    ? round((($leadsThisWeek - $leadsLastWeek) / $leadsLastWeek) * 100, 1)
                    : 0,
                'projects_won' => $projectsWonThisWeek,
                'revenue_this_week' => $revenueThisWeek,
                'revenue_last_week' => $revenueLastWeek,
                'revenue_change_percent' => $revenueLastWeek > 0
                    ? round((($revenueThisWeek - $revenueLastWeek) / $revenueLastWeek) * 100, 1)
                    : 0,
                'content_published' => $contentPublishedThisWeek,
                'conversion_rate' => $conversionRate,
                'pipeline_value' => $pipelineValue,
            ],
            'leads' => [
                'total' => $leadsThisWeek,
                'by_status' => $leadsByStatus,
                'by_source' => $leadsBySource,
            ],
            'projects' => [
                'won' => $projectsWonThisWeek,
                'revenue' => $revenueThisWeek,
            ],
            'content' => [
                'published' => $contentPublishedThisWeek,
                'top_performing' => $topContentByLeads,
            ],
            'portfolio' => [
                'top_by_inquiries' => $topPortfolioByInquiries,
            ],
        ];
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::critical('Weekly report generation job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
