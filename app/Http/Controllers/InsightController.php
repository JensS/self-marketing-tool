<?php

namespace App\Http\Controllers;

use App\Models\AIInsight;
use App\Services\AI\InsightGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InsightController extends Controller
{
    /**
     * Display the AI insights feed with filters.
     *
     * Shows insights focused on business outcomes, organized by priority
     * and type (performance_alert, business_opportunity, positioning_alert, etc.).
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get filter parameters
        $filter = $request->input('filter', 'all'); // all, unread, high_priority
        $insightType = $request->input('type', null);

        // Build query
        $query = AIInsight::where('user_id', $user->id);

        // Apply filters
        if ($filter === 'unread') {
            $query->where('is_read', false);
        } elseif ($filter === 'high_priority') {
            $query->whereIn('priority', ['high', 'urgent']);
        }

        if ($insightType) {
            $query->where('insight_type', $insightType);
        }

        // Get insights
        $insights = $query
            ->orderByRaw("CASE
                WHEN priority = 'urgent' THEN 1
                WHEN priority = 'high' THEN 2
                WHEN priority = 'medium' THEN 3
                ELSE 4
            END")
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Get summary statistics
        $totalInsights = AIInsight::where('user_id', $user->id)->count();
        $unreadCount = AIInsight::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();
        $highPriorityCount = AIInsight::where('user_id', $user->id)
            ->whereIn('priority', ['high', 'urgent'])
            ->where('is_read', false)
            ->count();

        // Get insights by type for filtering UI
        $insightsByType = AIInsight::where('user_id', $user->id)
            ->selectRaw('insight_type, COUNT(*) as count')
            ->groupBy('insight_type')
            ->pluck('count', 'insight_type');

        return view('insights.index', compact(
            'insights',
            'totalInsights',
            'unreadCount',
            'highPriorityCount',
            'insightsByType',
            'filter',
            'insightType'
        ));
    }

    /**
     * Display a single insight with full details.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $insight = AIInsight::where('user_id', Auth::id())
            ->with('todos')
            ->findOrFail($id);

        // Automatically mark as read when viewed
        if (!$insight->is_read) {
            $insight->update(['is_read' => true]);
        }

        return view('insights.show', compact('insight'));
    }

    /**
     * Mark an insight as read.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function markRead($id)
    {
        $insight = AIInsight::where('user_id', Auth::id())
            ->findOrFail($id);

        $insight->update(['is_read' => true]);

        return redirect()
            ->back()
            ->with('success', 'Insight marked as read!');
    }

    /**
     * Dismiss an insight.
     *
     * Marks as read and removes from active feed.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function dismiss($id)
    {
        $insight = AIInsight::where('user_id', Auth::id())
            ->findOrFail($id);

        $insight->update(['is_read' => true]);

        return redirect()
            ->route('insights.index')
            ->with('success', 'Insight dismissed!');
    }

    /**
     * Manually trigger insight generation.
     *
     * Runs the AI insight generator service to analyze current business data
     * and generate actionable insights.
     *
     * @param InsightGeneratorService $insightGenerator
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generate(InsightGeneratorService $insightGenerator)
    {
        try {
            $user = Auth::user();

            // Generate insights for all insight types
            $insightTypes = [
                'performance_alert',
                'business_opportunity',
                'positioning_alert',
                'optimization_tip',
                'trend_detection'
            ];

            $generatedCount = 0;

            foreach ($insightTypes as $type) {
                $insights = $insightGenerator->generateInsights($user->id, $type);
                $generatedCount += count($insights);
            }

            if ($generatedCount > 0) {
                return redirect()
                    ->route('insights.index')
                    ->with('success', "Generated {$generatedCount} new insights!");
            } else {
                return redirect()
                    ->route('insights.index')
                    ->with('info', 'No new insights to generate at this time.');
            }
        } catch (\Exception $e) {
            return redirect()
                ->route('insights.index')
                ->with('error', 'Failed to generate insights: ' . $e->getMessage());
        }
    }
}
