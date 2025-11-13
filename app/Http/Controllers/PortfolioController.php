<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Services\Analytics\PortfolioPerformanceAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PortfolioController extends Controller
{
    /**
     * Display a grid of portfolio items with performance metrics.
     *
     * @param PortfolioPerformanceAnalyzer $analyzer
     * @return \Illuminate\View\View
     */
    public function index(PortfolioPerformanceAnalyzer $analyzer)
    {
        $user = Auth::user();

        // Get all portfolio items with their metrics
        $portfolioItems = PortfolioItem::where('user_id', $user->id)
            ->with(['portfolioItemMetric', 'leads', 'awardSubmissions'])
            ->orderBy('is_featured', 'desc')
            ->orderBy('published_at', 'desc')
            ->get();

        // Calculate performance metrics for each item
        $portfolioItemsWithMetrics = $portfolioItems->map(function ($item) use ($analyzer) {
            $performance = $analyzer->calculateItemPerformance($item->id);
            $item->performance = $performance;
            return $item;
        });

        // Get top performing items
        $topPerformers = $analyzer->getTopPerformingItems($user->id, 5);

        return view('portfolio.index', compact('portfolioItemsWithMetrics', 'topPerformers'));
    }

    /**
     * Show a single portfolio item with detailed performance.
     *
     * @param int $id
     * @param PortfolioPerformanceAnalyzer $analyzer
     * @return \Illuminate\View\View
     */
    public function show($id, PortfolioPerformanceAnalyzer $analyzer)
    {
        $user = Auth::user();

        $portfolioItem = PortfolioItem::where('user_id', $user->id)
            ->with([
                'portfolioItemMetric',
                'leads.sourcePlatform',
                'leads.projects',
                'awardSubmissions'
            ])
            ->findOrFail($id);

        // Calculate detailed performance metrics
        $performance = $analyzer->calculateItemPerformance($id);
        $roi = $analyzer->calculateROI($id);

        // Get leads attributed to this portfolio item
        $leads = $portfolioItem->leads()
            ->with(['sourcePlatform', 'projects'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('portfolio.show', compact('portfolioItem', 'performance', 'roi', 'leads'));
    }

    /**
     * Show the form to create a new portfolio item.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('portfolio.create');
    }

    /**
     * Store a newly created portfolio item.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_title' => 'required|string|max:255',
            'client_name' => 'nullable|string|max:255',
            'is_client_anonymous' => 'boolean',
            'category' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'other'
            ])],
            'description' => 'required|string',
            'thumbnail_url' => 'nullable|url|max:500',
            'hero_image_url' => 'nullable|url|max:500',
            'vimeo_url' => 'nullable|url|max:500',
            'youtube_url' => 'nullable|url|max:500',
            'website_url' => 'nullable|url|max:500',
            'awards_received' => 'nullable|array',
            'awards_received.*' => 'string|max:255',
            'press_mentions' => 'nullable|array',
            'press_mentions.*' => 'string|max:255',
            'is_featured' => 'boolean',
            'production_cost' => 'nullable|numeric|min:0',
            'published_at' => 'nullable|date',
        ]);

        $validated['user_id'] = Auth::id();

        $portfolioItem = PortfolioItem::create($validated);

        return redirect()
            ->route('portfolio.show', $portfolioItem->id)
            ->with('success', 'Portfolio item created successfully!');
    }

    /**
     * Show the form to edit a portfolio item.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $portfolioItem = PortfolioItem::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('portfolio.edit', compact('portfolioItem'));
    }

    /**
     * Update the specified portfolio item.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $portfolioItem = PortfolioItem::where('user_id', Auth::id())
            ->findOrFail($id);

        $validated = $request->validate([
            'project_title' => 'required|string|max:255',
            'client_name' => 'nullable|string|max:255',
            'is_client_anonymous' => 'boolean',
            'category' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'other'
            ])],
            'description' => 'required|string',
            'thumbnail_url' => 'nullable|url|max:500',
            'hero_image_url' => 'nullable|url|max:500',
            'vimeo_url' => 'nullable|url|max:500',
            'youtube_url' => 'nullable|url|max:500',
            'website_url' => 'nullable|url|max:500',
            'awards_received' => 'nullable|array',
            'awards_received.*' => 'string|max:255',
            'press_mentions' => 'nullable|array',
            'press_mentions.*' => 'string|max:255',
            'is_featured' => 'boolean',
            'production_cost' => 'nullable|numeric|min:0',
            'published_at' => 'nullable|date',
        ]);

        $portfolioItem->update($validated);

        return redirect()
            ->route('portfolio.show', $portfolioItem->id)
            ->with('success', 'Portfolio item updated successfully!');
    }

    /**
     * Delete the specified portfolio item.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $portfolioItem = PortfolioItem::where('user_id', Auth::id())
            ->findOrFail($id);

        $portfolioItem->delete();

        return redirect()
            ->route('portfolio.index')
            ->with('success', 'Portfolio item deleted successfully!');
    }
}
