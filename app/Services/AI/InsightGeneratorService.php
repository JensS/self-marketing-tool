<?php

namespace App\Services\AI;

use App\Models\AIInsight;
use App\Models\User;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Exception;

/**
 * AI Insight Generator Service
 *
 * Generates business-focused insights using AI (OpenAI/Anthropic Claude).
 *
 * Focus: BUSINESS OUTCOMES, not vanity metrics
 * - Lead generation and conversion
 * - Client acquisition and retention
 * - Revenue growth and ROI
 * - Positioning and market fit
 *
 * Insight Types:
 * - performance_alert: Business metrics declining
 * - business_opportunity: Patterns detected for growth
 * - positioning_alert: Content misaligned with target clients
 * - optimization_tip: Time/resource ROI improvements
 * - trend_detection: Industry or competitor trends
 */
class InsightGeneratorService
{
    protected string $aiProvider;
    protected string $model;

    /**
     * Create a new InsightGeneratorService instance.
     */
    public function __construct()
    {
        $this->aiProvider = config('ai.provider', 'openai');
        $this->model = config('ai.openai.model', 'gpt-4-turbo-preview');
    }

    /**
     * Generate weekly insights for a user.
     *
     * Analyzes the past week of data and generates actionable business insights.
     *
     * @param User $user User to generate insights for
     * @return array Generated insights
     * @throws Exception If AI generation fails
     */
    public function generateWeeklyInsights(User $user): array
    {
        try {
            Log::info('Generating weekly AI insights', ['user_id' => $user->id]);

            // Gather data from past week
            $data = $this->gatherInsightData($user);

            // Build AI prompt focused on business outcomes
            $prompt = $this->buildBusinessOutcomePrompt($data);

            // Call AI service
            $insights = $this->callAI($prompt);

            // Store insights in database
            $storedInsights = $this->storeInsights($insights, $user);

            Log::info('Weekly AI insights generated', [
                'user_id' => $user->id,
                'insights_count' => count($storedInsights),
            ]);

            return $storedInsights;

        } catch (Exception $e) {
            Log::error('Failed to generate weekly insights', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Gather data for insight generation.
     *
     * Collects metrics from the past week including:
     * - Lead activity and conversion rates
     * - Content performance and engagement
     * - Portfolio item views and inquiries
     * - Project wins and revenue
     *
     * @param User $user User to gather data for
     * @return array Data snapshot for AI analysis
     */
    public function gatherInsightData(User $user): array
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
            ->with('sourcePlatform')
            ->get()
            ->groupBy('sourcePlatform.type')
            ->map(fn($group) => $group->count())
            ->toArray();

        // Project metrics
        $projectsWonThisWeek = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('created_at', '>=', $oneWeekAgo)
            ->count();

        $revenueThisWeek = Project::where('user_id', $user->id)
            ->where('status', 'won')
            ->where('created_at', '>=', $oneWeekAgo)
            ->sum('value');

        // Content performance
        $contentPublishedThisWeek = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->where('published_at', '>=', $oneWeekAgo)
            ->count();

        // Top performing content by lead generation
        $topContentByLeads = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->withCount(['leads' => function ($query) use ($oneWeekAgo) {
                $query->where('created_at', '>=', $oneWeekAgo);
            }])
            ->orderBy('leads_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'title' => $item->title,
                    'type' => $item->type,
                    'leads_count' => $item->leads_count,
                    'platform' => $item->platform->type,
                ];
            })
            ->toArray();

        // Portfolio performance
        $portfolioViewsThisWeek = PortfolioItem::where('user_id', $user->id)
            ->with(['portfolioItemMetric'])
            ->get()
            ->sum(fn($item) => $item->portfolioItemMetric?->views ?? 0);

        $topPortfolioByInquiries = PortfolioItem::where('user_id', $user->id)
            ->withCount(['leads' => function ($query) use ($oneWeekAgo) {
                $query->where('created_at', '>=', $oneWeekAgo);
            }])
            ->orderBy('leads_count', 'desc')
            ->limit(3)
            ->get()
            ->map(function ($item) {
                return [
                    'title' => $item->project_title,
                    'client' => $item->is_client_anonymous ? 'Confidential' : $item->client_name,
                    'leads_count' => $item->leads_count,
                    'category' => $item->category,
                ];
            })
            ->toArray();

        // Client relationship metrics
        $repeatClientRate = $this->calculateRepeatClientRate($user);

        return [
            'time_period' => [
                'start' => $oneWeekAgo->toDateString(),
                'end' => now()->toDateString(),
            ],
            'leads' => [
                'this_week' => $leadsThisWeek,
                'last_week' => $leadsLastWeek,
                'change' => $leadsLastWeek > 0 ? round((($leadsThisWeek - $leadsLastWeek) / $leadsLastWeek) * 100, 1) : 0,
                'by_status' => $leadsByStatus,
                'by_source' => $leadsBySource,
            ],
            'projects' => [
                'won_this_week' => $projectsWonThisWeek,
                'revenue_this_week' => $revenueThisWeek,
            ],
            'content' => [
                'published_this_week' => $contentPublishedThisWeek,
                'top_performing' => $topContentByLeads,
            ],
            'portfolio' => [
                'total_views' => $portfolioViewsThisWeek,
                'top_by_inquiries' => $topPortfolioByInquiries,
            ],
            'clients' => [
                'repeat_rate' => $repeatClientRate,
            ],
        ];
    }

    /**
     * Calculate repeat client rate.
     *
     * @param User $user User to calculate for
     * @return float Repeat client rate as percentage
     */
    protected function calculateRepeatClientRate(User $user): float
    {
        $totalProjects = Project::where('user_id', $user->id)->count();
        $repeatProjects = Project::where('user_id', $user->id)
            ->where('is_repeat_client', true)
            ->count();

        return $totalProjects > 0 ? round(($repeatProjects / $totalProjects) * 100, 1) : 0;
    }

    /**
     * Build AI prompt focused on business outcomes.
     *
     * @param array $data Gathered insight data
     * @return string AI prompt
     */
    public function buildBusinessOutcomePrompt(array $data): string
    {
        $dataJson = json_encode($data, JSON_PRETTY_PRINT);

        return <<<PROMPT
You are a business intelligence analyst for a freelance advertising director / creative professional.

Your task is to analyze their marketing performance data and generate actionable insights focused ONLY on business outcomes: lead generation, client acquisition, revenue growth, and positioning.

CRITICAL: Ignore vanity metrics like followers or likes unless they directly correlate with business results.

Data for the past week:
{$dataJson}

Generate 3-5 insights in the following JSON format:
{
  "insights": [
    {
      "insight_type": "performance_alert|business_opportunity|positioning_alert|optimization_tip|trend_detection",
      "title": "Brief, impactful title (max 60 chars)",
      "description": "Clear explanation of what's happening and why it matters (2-3 sentences)",
      "actionable_recommendation": "Specific action to take (1 sentence, starts with action verb)",
      "priority": "high|medium|low",
      "data_evidence": "Key metrics supporting this insight"
    }
  ]
}

Insight type definitions:
- performance_alert: Business metrics declining (leads down, conversion dropping, revenue falling)
- business_opportunity: Pattern detected for growth (content type generating leads, portfolio piece driving inquiries)
- positioning_alert: Content misaligned with desired clients (attracting wrong audience)
- optimization_tip: Time/resource ROI improvements (spending time on low-value activities)
- trend_detection: Industry or competitor trends worth noting

Focus on:
1. What's driving actual paid work (not just engagement)
2. Which marketing efforts generate leads
3. Portfolio pieces that book projects
4. Content types that convert
5. Client relationship patterns (repeat vs. one-off)

Be specific, actionable, and business-focused. No fluff.
PROMPT;
    }

    /**
     * Call AI service to generate insights.
     *
     * @param string $prompt AI prompt
     * @return array Parsed insights
     * @throws Exception If AI call fails
     */
    protected function callAI(string $prompt): array
    {
        try {
            $response = OpenAI::chat()->create([
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a business intelligence analyst focused on lead generation and revenue growth for creative professionals.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.7,
            ]);

            $content = $response->choices[0]->message->content;
            $parsed = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Failed to parse AI response as JSON: ' . json_last_error_msg());
            }

            return $parsed['insights'] ?? [];

        } catch (Exception $e) {
            Log::error('AI call failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Store insights in database.
     *
     * @param array $insights Generated insights
     * @param User $user User to associate insights with
     * @return array Stored insight models
     */
    protected function storeInsights(array $insights, User $user): array
    {
        $storedInsights = [];

        foreach ($insights as $insight) {
            try {
                $stored = AIInsight::create([
                    'user_id' => $user->id,
                    'insight_type' => $insight['insight_type'],
                    'title' => $insight['title'],
                    'description' => $insight['description'],
                    'actionable_recommendation' => $insight['actionable_recommendation'],
                    'priority' => $insight['priority'],
                    'data_snapshot' => [
                        'data_evidence' => $insight['data_evidence'] ?? null,
                        'generated_at' => now()->toIso8601String(),
                    ],
                    'is_read' => false,
                ]);

                $storedInsights[] = $stored;

            } catch (Exception $e) {
                Log::error('Failed to store insight', [
                    'insight' => $insight,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $storedInsights;
    }
}
