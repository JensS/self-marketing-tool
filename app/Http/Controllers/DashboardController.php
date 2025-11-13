<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Todo;
use App\Models\AIInsight;
use App\Services\Analytics\PortfolioPerformanceAnalyzer;
use App\Services\Analytics\ClientRelationshipAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display the main dashboard with business health overview.
     *
     * This is the central hub showing:
     * - Business health score (leads this month, conversion rate, pipeline value)
     * - Urgent actions (top 3 high-priority todos)
     * - Marketing efficiency (leads per hour by platform)
     * - Latest AI insights (top 2 unread)
     *
     * @param PortfolioPerformanceAnalyzer $portfolioAnalyzer
     * @param ClientRelationshipAnalyzer $clientAnalyzer
     * @return \Illuminate\View\View
     */
    public function index(
        PortfolioPerformanceAnalyzer $portfolioAnalyzer,
        ClientRelationshipAnalyzer $clientAnalyzer
    ) {
        $user = Auth::user();
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();

        // Business Health Score Metrics
        $leadsThisMonth = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $monthStart)
            ->count();

        $qualifiedLeadsThisMonth = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $monthStart)
            ->whereIn('status', ['qualified', 'proposal_sent', 'negotiation', 'won'])
            ->count();

        $wonLeadsThisMonth = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $monthStart)
            ->where('status', 'won')
            ->count();

        $conversionRate = $qualifiedLeadsThisMonth > 0
            ? round(($wonLeadsThisMonth / $qualifiedLeadsThisMonth) * 100, 1)
            : 0;

        $pipelineValue = Lead::where('user_id', $user->id)
            ->whereIn('status', ['qualified', 'proposal_sent', 'negotiation'])
            ->sum('value');

        // Urgent Actions - Top 3 high-priority todos
        $urgentTodos = Todo::where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereIn('priority', ['high', 'urgent'])
            ->orderByRaw("CASE
                WHEN priority = 'urgent' THEN 1
                WHEN priority = 'high' THEN 2
                ELSE 3
            END")
            ->orderBy('due_date', 'asc')
            ->limit(3)
            ->get();

        // Marketing Efficiency - Leads per platform
        $leadsByPlatform = Lead::where('user_id', $user->id)
            ->where('created_at', '>=', $monthStart)
            ->whereNotNull('source_platform_id')
            ->selectRaw('source_platform_id, COUNT(*) as lead_count')
            ->groupBy('source_platform_id')
            ->with('sourcePlatform')
            ->get()
            ->map(function ($lead) {
                return [
                    'platform' => $lead->sourcePlatform?->name ?? 'Unknown',
                    'lead_count' => $lead->lead_count,
                ];
            });

        // Latest AI Insights - Top 2 unread
        $latestInsights = AIInsight::where('user_id', $user->id)
            ->where('is_read', false)
            ->orderByRaw("CASE
                WHEN priority = 'urgent' THEN 1
                WHEN priority = 'high' THEN 2
                WHEN priority = 'medium' THEN 3
                ELSE 4
            END")
            ->orderBy('created_at', 'desc')
            ->limit(2)
            ->get();

        // Portfolio Performance Overview (using analyzer)
        $portfolioPerformance = $portfolioAnalyzer->getTopPerformingItems($user->id, 5);

        // Client Relationship Metrics (using analyzer)
        $clientMetrics = $clientAnalyzer->getRelationshipHealthMetrics($user->id);

        return view('dashboard.index', compact(
            'leadsThisMonth',
            'qualifiedLeadsThisMonth',
            'wonLeadsThisMonth',
            'conversionRate',
            'pipelineValue',
            'urgentTodos',
            'leadsByPlatform',
            'latestInsights',
            'portfolioPerformance',
            'clientMetrics'
        ));
    }
}
