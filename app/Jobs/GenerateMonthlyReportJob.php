<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Report;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use App\Models\ClientRelationship;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;

/**
 * Generate Monthly Report Job
 *
 * Creates comprehensive monthly reports for all users.
 *
 * This job:
 * - Compiles data for the past 30 days
 * - More comprehensive than weekly reports
 * - Includes deeper analysis: client retention, portfolio ROI, content effectiveness
 * - Stores report as a Report record with type='monthly'
 * - Handles errors gracefully per user
 *
 * Scheduled: Monthly on the 1st at 6 AM
 */
class GenerateMonthlyReportJob implements ShouldQueue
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
        Log::info('Starting monthly report generation job');

        try {
            // Get all users
            $users = User::all();

            if ($users->isEmpty()) {
                Log::info('No users found to generate monthly reports for');
                return;
            }

            $successCount = 0;
            $failureCount = 0;

            foreach ($users as $user) {
                try {
                    Log::info('Generating monthly report for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                    ]);

                    // Generate report data
                    $reportData = $this->compileMonthlyData($user);

                    // Store report in database
                    $report = Report::create([
                        'user_id' => $user->id,
                        'type' => 'monthly',
                        'title' => 'Monthly Report - ' . now()->subMonth()->format('F Y'),
                        'date_from' => now()->subMonth()->startOfDay(),
                        'date_to' => now()->endOfDay(),
                        'data' => $reportData,
                        'generated_at' => now(),
                    ]);

                    $successCount++;

                    Log::info('Monthly report generated successfully', [
                        'user_id' => $user->id,
                        'report_id' => $report->id,
                    ]);

                } catch (Exception $e) {
                    $failureCount++;

                    Log::error('Failed to generate monthly report for user', [
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'error' => $e->getMessage(),
                    ]);

                    // Continue to next user instead of failing entire job
                    continue;
                }
            }

            Log::info('Monthly report generation job completed', [
                'total_users' => $users->count(),
                'successful' => $successCount,
                'failed' => $failureCount,
            ]);

        } catch (Exception $e) {
            Log::error('Monthly report generation job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Don't throw exception - we don't want to stop the queue
            // Just log the error and mark job as handled
        }
    }

    /**
     * Compile monthly data for the report.
     *
     * @param User $user User to compile data for
     * @return array Report data
     */
    protected function compileMonthlyData(User $user): array
    {
        $oneMonthAgo = now()->subMonth();
        $twoMonthsAgo = now()->subMonths(2);

        // Lead metrics
        $leadsThisMonth = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneMonthAgo)
            ->count();

        $leadsLastMonth = Lead::where('user_id', $user->id)
            ->whereBetween('created_at', [$twoMonthsAgo, $oneMonthAgo])
            ->count();

        $leadsByStatus = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneMonthAgo)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $leadsBySource = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $oneMonthAgo)
            ->join('platforms', 'leads.source_platform_id', '=', 'platforms.id')
            ->selectRaw('platforms.type, COUNT(*) as count')
            ->groupBy('platforms.type')
            ->pluck('count', 'type')
            ->toArray();

        // Project metrics
        $projectsWonThisMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('updated_at', '>=', $oneMonthAgo)
            ->count();

        $projectsWonLastMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->whereBetween('updated_at', [$twoMonthsAgo, $oneMonthAgo])
            ->count();

        $revenueThisMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('updated_at', '>=', $oneMonthAgo)
            ->sum('value');

        $revenueLastMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->whereBetween('updated_at', [$twoMonthsAgo, $oneMonthAgo])
            ->sum('value');

        $averageProjectValue = $projectsWonThisMonth > 0
            ? round($revenueThisMonth / $projectsWonThisMonth, 2)
            : 0;

        // Content metrics
        $contentPublishedThisMonth = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->where('published_at', '>=', $oneMonthAgo)
            ->count();

        $contentByPlatform = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->where('published_at', '>=', $oneMonthAgo)
            ->join('platforms', 'content_items.platform_id', '=', 'platforms.id')
            ->selectRaw('platforms.type, COUNT(*) as count')
            ->groupBy('platforms.type')
            ->pluck('count', 'type')
            ->toArray();

        // Top performing content by leads
        $topContentByLeads = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->withCount(['leads' => function ($query) use ($oneMonthAgo) {
                $query->where('created_at', '>=', $oneMonthAgo);
            }])
            ->having('leads_count', '>', 0)
            ->orderBy('leads_count', 'desc')
            ->limit(10)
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
            ->withCount(['leads' => function ($query) use ($oneMonthAgo) {
                $query->where('created_at', '>=', $oneMonthAgo);
            }])
            ->having('leads_count', '>', 0)
            ->orderBy('leads_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->project_title,
                    'client' => $item->is_client_anonymous ? 'Confidential' : $item->client_name,
                    'leads_count' => $item->leads_count,
                    'category' => $item->category,
                    'production_cost' => $item->production_cost,
                ];
            })
            ->toArray();

        // Client relationship metrics
        $totalClients = ClientRelationship::where('user_id', $user->id)->count();

        $repeatClients = ClientRelationship::where('user_id', $user->id)
            ->where('total_projects_count', '>', 1)
            ->count();

        $repeatClientRate = $totalClients > 0
            ? round(($repeatClients / $totalClients) * 100, 1)
            : 0;

        $topClientsByRevenue = ClientRelationship::where('user_id', $user->id)
            ->orderBy('total_value', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->client_name,
                    'total_projects' => $client->total_projects_count,
                    'total_value' => $client->total_value,
                    'last_project_date' => $client->last_project_date?->format('M d, Y'),
                    'relationship_status' => $client->relationship_status,
                ];
            })
            ->toArray();

        // Conversion metrics
        $convertedLeadsThisMonth = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('created_at', '>=', $oneMonthAgo)
            ->count();

        $conversionRate = $leadsThisMonth > 0
            ? round(($convertedLeadsThisMonth / $leadsThisMonth) * 100, 1)
            : 0;

        // Pipeline metrics
        $pipelineValue = Lead::where('user_id', $user->id)
            ->whereIn('status', ['contacted', 'proposal', 'negotiation'])
            ->sum('estimated_value');

        $pipelineCount = Lead::where('user_id', $user->id)
            ->whereIn('status', ['contacted', 'proposal', 'negotiation'])
            ->count();

        return [
            'summary' => [
                'period' => [
                    'from' => $oneMonthAgo->format('M d, Y'),
                    'to' => now()->format('M d, Y'),
                ],
                'leads_this_month' => $leadsThisMonth,
                'leads_last_month' => $leadsLastMonth,
                'leads_change_percent' => $leadsLastMonth > 0
                    ? round((($leadsThisMonth - $leadsLastMonth) / $leadsLastMonth) * 100, 1)
                    : 0,
                'projects_won' => $projectsWonThisMonth,
                'projects_won_last_month' => $projectsWonLastMonth,
                'revenue_this_month' => $revenueThisMonth,
                'revenue_last_month' => $revenueLastMonth,
                'revenue_change_percent' => $revenueLastMonth > 0
                    ? round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100, 1)
                    : 0,
                'average_project_value' => $averageProjectValue,
                'content_published' => $contentPublishedThisMonth,
                'conversion_rate' => $conversionRate,
                'pipeline_value' => $pipelineValue,
                'pipeline_count' => $pipelineCount,
            ],
            'leads' => [
                'total' => $leadsThisMonth,
                'by_status' => $leadsByStatus,
                'by_source' => $leadsBySource,
            ],
            'projects' => [
                'won' => $projectsWonThisMonth,
                'revenue' => $revenueThisMonth,
                'average_value' => $averageProjectValue,
            ],
            'content' => [
                'published' => $contentPublishedThisMonth,
                'by_platform' => $contentByPlatform,
                'top_performing' => $topContentByLeads,
            ],
            'portfolio' => [
                'top_by_inquiries' => $topPortfolioByInquiries,
            ],
            'clients' => [
                'total' => $totalClients,
                'repeat_clients' => $repeatClients,
                'repeat_rate' => $repeatClientRate,
                'top_by_revenue' => $topClientsByRevenue,
            ],
        ];
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::critical('Monthly report generation job failed after all retries', [
            'error' => $exception->getMessage(),
        ]);
    }
}
