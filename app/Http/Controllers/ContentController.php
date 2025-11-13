<?php

namespace App\Http\Controllers;

use App\Models\ContentItem;
use App\Models\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContentController extends Controller
{
    /**
     * Display all content across platforms with filters.
     *
     * Shows content items from all connected platforms (Instagram, YouTube, etc.)
     * with performance metrics focused on business outcomes (leads generated).
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get filter parameters
        $platformId = $request->input('platform');
        $contentType = $request->input('type');
        $sortBy = $request->input('sort', 'recent'); // recent, leads, engagement

        // Get user's platforms
        $platforms = Platform::where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        // Build content query
        $query = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->with(['platform', 'leads', 'contentMetrics']);

        // Apply filters
        if ($platformId) {
            $query->where('platform_id', $platformId);
        }

        if ($contentType) {
            $query->where('type', $contentType);
        }

        // Apply sorting
        switch ($sortBy) {
            case 'leads':
                $query->withCount('leads')
                    ->orderBy('leads_count', 'desc');
                break;
            case 'engagement':
                // Sort by latest content metric engagement
                $query->orderBy('published_at', 'desc');
                break;
            default: // 'recent'
                $query->orderBy('published_at', 'desc');
                break;
        }

        // Get content items
        $contentItems = $query->paginate(20);

        // Calculate summary statistics
        $totalContent = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();

        $contentWithLeads = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->has('leads')->count();

        $totalLeadsFromContent = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->withCount('leads')->get()->sum('leads_count');

        // Get content by platform for stats
        $contentByPlatform = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
            ->selectRaw('platform_id, COUNT(*) as count')
            ->groupBy('platform_id')
            ->with('platform')
            ->get();

        return view('content.index', compact(
            'contentItems',
            'platforms',
            'totalContent',
            'contentWithLeads',
            'totalLeadsFromContent',
            'contentByPlatform',
            'platformId',
            'contentType',
            'sortBy'
        ));
    }

    /**
     * Display a single content item with detailed performance metrics.
     *
     * Shows:
     * - Performance metrics over time
     * - Leads attributed to this content
     * - ROI analysis (time invested vs. leads generated)
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $user = Auth::user();

        $contentItem = ContentItem::whereHas('platform', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
            ->with([
                'platform',
                'contentMetrics' => function ($query) {
                    $query->orderBy('recorded_at', 'asc');
                },
                'leads.sourcePlatform',
                'leads.projects'
            ])
            ->findOrFail($id);

        // Get all metrics for this content item, ordered by date
        $metrics = $contentItem->contentMetrics;

        // Calculate total leads attributed
        $leadsAttributed = $contentItem->leads;
        $totalLeadValue = $leadsAttributed->sum('value');
        $wonLeads = $leadsAttributed->where('status', 'won')->count();

        // Performance summary
        $latestMetric = $metrics->last();

        return view('content.show', compact(
            'contentItem',
            'metrics',
            'leadsAttributed',
            'totalLeadValue',
            'wonLeads',
            'latestMetric'
        ));
    }
}
