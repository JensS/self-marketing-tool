<?php

namespace App\Services\Analytics;

use App\Models\PortfolioItem;
use App\Models\User;
use App\Models\Lead;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Portfolio Performance Analyzer
 *
 * Analyzes portfolio items by business value, not vanity metrics.
 *
 * Key principle: A portfolio piece with 100 views that generates 2 leads
 * is MORE valuable than a piece with 10,000 views and zero leads.
 *
 * Metrics calculated:
 * - Lead generation per portfolio item
 * - Project conversion rate
 * - Revenue attributed to portfolio pieces
 * - ROI (revenue vs. production cost)
 * - Time-to-inquiry (how long before portfolio generates leads)
 *
 * Sorting priority: Business value > Lead generation > Views
 */
class PortfolioPerformanceAnalyzer
{
    /**
     * Analyze portfolio performance for a user.
     *
     * Returns portfolio items ranked by business value with detailed metrics.
     *
     * @param User $user User to analyze portfolio for
     * @return array Portfolio performance analysis
     */
    public function analyzePortfolioPerformance(User $user): array
    {
        Log::info('Analyzing portfolio performance', ['user_id' => $user->id]);

        $portfolioItems = PortfolioItem::where('user_id', $user->id)
            ->with(['portfolioItemMetric', 'leads', 'leads.projects'])
            ->get();

        if ($portfolioItems->isEmpty()) {
            return [
                'total_items' => 0,
                'items' => [],
                'summary' => [
                    'total_revenue_attributed' => 0,
                    'total_leads_generated' => 0,
                    'average_roi' => 0,
                    'top_performer' => null,
                ],
            ];
        }

        // Calculate metrics for each portfolio item
        $analyzedItems = $portfolioItems->map(function ($item) {
            return $this->calculateItemMetrics($item);
        });

        // Sort by business value (revenue > leads > views)
        $sortedItems = $analyzedItems->sortByDesc(function ($item) {
            return ($item['revenue_generated'] * 1000) + ($item['leads_count'] * 100) + $item['views'];
        })->values();

        // Calculate summary statistics
        $summary = [
            'total_revenue_attributed' => $sortedItems->sum('revenue_generated'),
            'total_leads_generated' => $sortedItems->sum('leads_count'),
            'average_roi' => $sortedItems->avg('roi'),
            'top_performer' => $sortedItems->first(),
            'items_with_leads' => $sortedItems->where('leads_count', '>', 0)->count(),
            'items_with_conversions' => $sortedItems->where('projects_count', '>', 0)->count(),
            'average_conversion_rate' => $sortedItems->avg('lead_to_project_rate'),
        ];

        Log::info('Portfolio performance analyzed', [
            'user_id' => $user->id,
            'total_items' => $portfolioItems->count(),
            'total_revenue' => $summary['total_revenue_attributed'],
            'total_leads' => $summary['total_leads_generated'],
        ]);

        return [
            'total_items' => $portfolioItems->count(),
            'items' => $sortedItems->toArray(),
            'summary' => $summary,
        ];
    }

    /**
     * Calculate detailed metrics for a single portfolio item.
     *
     * @param PortfolioItem $item Portfolio item to analyze
     * @return array Item metrics
     */
    protected function calculateItemMetrics(PortfolioItem $item): array
    {
        $leads = $item->leads;
        $leadsCount = $leads->count();

        // Get projects won from these leads
        $projects = $leads->flatMap->projects->where('status', 'won');
        $projectsCount = $projects->count();

        // Calculate revenue generated
        $revenueGenerated = $projects->sum('value');

        // Calculate ROI
        $roi = $this->calculateROI($item);

        // Calculate conversion rate (leads to projects)
        $leadToProjectRate = $leadsCount > 0
            ? round(($projectsCount / $leadsCount) * 100, 1)
            : 0;

        // Get views from portfolio item metrics
        $views = $item->portfolioItemMetric?->views ?? 0;
        $inquiries = $item->portfolioItemMetric?->inquiries ?? 0;

        // Calculate view-to-lead conversion
        $viewToLeadRate = $views > 0
            ? round(($leadsCount / $views) * 100, 2)
            : 0;

        // Calculate days since published
        $daysSincePublished = $item->published_at
            ? now()->diffInDays($item->published_at)
            : null;

        // Calculate average time to first inquiry
        $timeToFirstInquiry = null;
        if ($leadsCount > 0 && $item->published_at) {
            $firstLead = $leads->sortBy('created_at')->first();
            if ($firstLead) {
                $timeToFirstInquiry = $item->published_at->diffInDays($firstLead->created_at);
            }
        }

        return [
            'id' => $item->id,
            'title' => $item->project_title,
            'client' => $item->is_client_anonymous ? 'Confidential' : $item->client_name,
            'category' => $item->category,
            'published_at' => $item->published_at?->toDateString(),
            'days_since_published' => $daysSincePublished,
            'is_featured' => $item->is_featured,

            // Business metrics (most important)
            'revenue_generated' => (float) $revenueGenerated,
            'leads_count' => $leadsCount,
            'projects_count' => $projectsCount,
            'lead_to_project_rate' => $leadToProjectRate,

            // ROI metrics
            'production_cost' => (float) $item->production_cost,
            'roi' => $roi,
            'roi_label' => $this->formatROI($roi),

            // Engagement metrics (secondary)
            'views' => $views,
            'inquiries' => $inquiries,
            'view_to_lead_rate' => $viewToLeadRate,

            // Time metrics
            'time_to_first_inquiry_days' => $timeToFirstInquiry,

            // Recognition
            'awards_received' => $item->awards_received ?? [],
            'press_mentions' => $item->press_mentions ?? [],

            // Business value score (for sorting)
            'business_value_score' => $this->calculateBusinessValueScore(
                $revenueGenerated,
                $leadsCount,
                $projectsCount,
                $views
            ),
        ];
    }

    /**
     * Calculate ROI for a portfolio item.
     *
     * ROI = (Revenue Generated - Production Cost) / Production Cost * 100
     *
     * @param PortfolioItem $item Portfolio item
     * @return float ROI percentage (or 0 if no production cost)
     */
    public function calculateROI(PortfolioItem $item): float
    {
        $productionCost = (float) $item->production_cost;

        if ($productionCost <= 0) {
            return 0;
        }

        $revenueGenerated = (float) $item->leads()
            ->whereHas('projects', function ($query) {
                $query->where('status', 'won');
            })
            ->with(['projects' => function ($query) {
                $query->where('status', 'won');
            }])
            ->get()
            ->flatMap->projects
            ->sum('value');

        $roi = (($revenueGenerated - $productionCost) / $productionCost) * 100;

        return round($roi, 1);
    }

    /**
     * Calculate business value score for sorting.
     *
     * Formula: (revenue * 1000) + (projects * 500) + (leads * 100) + (views * 1)
     * This heavily weights revenue and conversions over vanity metrics.
     *
     * @param float $revenue Revenue generated
     * @param int $leads Number of leads
     * @param int $projects Number of projects
     * @param int $views Number of views
     * @return float Business value score
     */
    protected function calculateBusinessValueScore(
        float $revenue,
        int $leads,
        int $projects,
        int $views
    ): float {
        return ($revenue * 1000) + ($projects * 500) + ($leads * 100) + ($views * 1);
    }

    /**
     * Format ROI as human-readable label.
     *
     * @param float $roi ROI percentage
     * @return string Formatted ROI label
     */
    protected function formatROI(float $roi): string
    {
        if ($roi === 0) {
            return 'No cost data';
        }

        if ($roi > 1000) {
            return '10x+ ROI';
        }

        if ($roi > 500) {
            return '5x+ ROI';
        }

        if ($roi > 200) {
            return '3x+ ROI';
        }

        if ($roi > 0) {
            return 'Positive ROI';
        }

        return 'Negative ROI';
    }

    /**
     * Get top performing portfolio items by business value.
     *
     * @param string $userId User ID
     * @param int $limit Number of items to return
     * @return Collection Top performing items
     */
    public function getTopPerformingItems(string $userId, int $limit = 5): Collection
    {
        $user = User::find($userId);

        if (!$user) {
            return collect([]);
        }

        return $this->getTopPerformers($user, 'business_value', $limit);
    }

    /**
     * Get top performing portfolio items by a specific metric.
     *
     * @param User $user User to analyze
     * @param string $metric Metric to sort by (revenue, leads, roi)
     * @param int $limit Number of items to return
     * @return Collection Top performing items
     */
    public function getTopPerformers(User $user, string $metric = 'revenue', int $limit = 5): Collection
    {
        $analysis = $this->analyzePortfolioPerformance($user);

        $items = collect($analysis['items']);

        $sortKey = match ($metric) {
            'revenue' => 'revenue_generated',
            'leads' => 'leads_count',
            'roi' => 'roi',
            'views' => 'views',
            default => 'business_value_score',
        };

        return $items->sortByDesc($sortKey)->take($limit);
    }

    /**
     * Get underperforming portfolio items that need attention.
     *
     * Identifies items that:
     * - Are featured but generate no leads
     * - Have high views but low lead conversion
     * - Are older than 6 months with no engagement
     *
     * @param User $user User to analyze
     * @return Collection Underperforming items
     */
    public function getUnderperformers(User $user): Collection
    {
        $analysis = $this->analyzePortfolioPerformance($user);
        $items = collect($analysis['items']);

        return $items->filter(function ($item) {
            // Featured items with no leads
            if ($item['is_featured'] && $item['leads_count'] === 0) {
                return true;
            }

            // High views (>100) but zero leads
            if ($item['views'] > 100 && $item['leads_count'] === 0) {
                return true;
            }

            // Old items (6+ months) with very low engagement
            if ($item['days_since_published'] > 180 && $item['views'] < 10) {
                return true;
            }

            // Negative ROI
            if ($item['roi'] < 0) {
                return true;
            }

            return false;
        });
    }

    /**
     * Generate portfolio performance insights.
     *
     * Returns actionable insights based on portfolio analysis.
     *
     * @param User $user User to generate insights for
     * @return array Portfolio insights
     */
    public function generateInsights(User $user): array
    {
        $analysis = $this->analyzePortfolioPerformance($user);
        $insights = [];

        // Check if portfolio is generating leads
        if ($analysis['summary']['total_leads_generated'] === 0) {
            $insights[] = [
                'type' => 'alert',
                'message' => 'Your portfolio has generated zero leads. Consider adding clearer calls-to-action or promoting your portfolio more actively.',
            ];
        }

        // Check for underutilized high-performers
        $topPerformer = $analysis['summary']['top_performer'];
        if ($topPerformer && $topPerformer['leads_count'] > 0 && !$topPerformer['is_featured']) {
            $insights[] = [
                'type' => 'opportunity',
                'message' => "'{$topPerformer['title']}' has generated {$topPerformer['leads_count']} leads but isn't featured. Make it prominent!",
            ];
        }

        // Check conversion rate
        $avgConversionRate = $analysis['summary']['average_conversion_rate'];
        if ($avgConversionRate > 0 && $avgConversionRate < 20) {
            $insights[] = [
                'type' => 'optimization',
                'message' => "Lead-to-project conversion rate is {$avgConversionRate}%. Focus on qualifying leads better or improving follow-up.",
            ];
        }

        // Check for negative ROI items
        $negativeROI = collect($analysis['items'])->where('roi', '<', 0);
        if ($negativeROI->isNotEmpty()) {
            $insights[] = [
                'type' => 'alert',
                'message' => "{$negativeROI->count()} portfolio item(s) have negative ROI. Review production costs or remove if not driving business.",
            ];
        }

        return $insights;
    }
}
