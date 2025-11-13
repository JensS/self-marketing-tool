<?php

namespace App\Http\Controllers;

use App\Models\Competitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompetitorController extends Controller
{
    /**
     * Display a list of competitors being tracked.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        $competitors = Competitor::where('user_id', $user->id)
            ->with(['competitorMetrics' => function ($query) {
                $query->latest('recorded_at')->limit(1);
            }])
            ->withCount('competitorContent')
            ->orderBy('is_active', 'desc')
            ->orderBy('name')
            ->get();

        // Calculate summary statistics
        $totalCompetitors = $competitors->count();
        $activeCompetitors = $competitors->where('is_active', true)->count();

        return view('competitors.index', compact('competitors', 'totalCompetitors', 'activeCompetitors'));
    }

    /**
     * Show the form to add a new competitor.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('competitors.create');
    }

    /**
     * Store a newly created competitor.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'platform_type' => ['required', 'string', Rule::in([
                'instagram', 'youtube', 'linkedin', 'tiktok', 'website', 'other'
            ])],
            'platform_handle' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['is_active'] = $validated['is_active'] ?? true;

        $competitor = Competitor::create($validated);

        return redirect()
            ->route('competitors.show', $competitor->id)
            ->with('success', 'Competitor added successfully!');
    }

    /**
     * Display competitor analysis with performance metrics.
     *
     * Shows:
     * - Competitor performance metrics over time
     * - Content strategy analysis
     * - Comparison with user's own metrics
     * - AI-generated insights on what's working for them
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $user = Auth::user();

        $competitor = Competitor::where('user_id', $user->id)
            ->with([
                'competitorMetrics' => function ($query) {
                    $query->orderBy('recorded_at', 'desc')->limit(30);
                },
                'competitorContent' => function ($query) {
                    $query->orderBy('published_at', 'desc')->limit(20);
                }
            ])
            ->findOrFail($id);

        // Get metrics history
        $metricsHistory = $competitor->competitorMetrics()
            ->orderBy('recorded_at', 'asc')
            ->get();

        // Get recent content
        $recentContent = $competitor->competitorContent()
            ->orderBy('published_at', 'desc')
            ->limit(10)
            ->get();

        // Calculate growth metrics
        $latestMetric = $competitor->competitorMetrics()
            ->latest('recorded_at')
            ->first();

        $previousMetric = $competitor->competitorMetrics()
            ->where('recorded_at', '<', $latestMetric?->recorded_at ?? now())
            ->latest('recorded_at')
            ->first();

        $growthMetrics = null;
        if ($latestMetric && $previousMetric) {
            $growthMetrics = [
                'follower_growth' => $latestMetric->follower_count - $previousMetric->follower_count,
                'engagement_change' => $latestMetric->engagement_rate - $previousMetric->engagement_rate,
            ];
        }

        return view('competitors.show', compact(
            'competitor',
            'metricsHistory',
            'recentContent',
            'latestMetric',
            'growthMetrics'
        ));
    }

    /**
     * Delete a competitor.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $competitor = Competitor::where('user_id', Auth::id())
            ->findOrFail($id);

        $competitor->delete();

        return redirect()
            ->route('competitors.index')
            ->with('success', 'Competitor removed successfully!');
    }
}
