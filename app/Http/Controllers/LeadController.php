<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Platform;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    /**
     * Display the lead kanban board view.
     *
     * Organizes leads into columns by status:
     * - inquiry
     * - qualified
     * - proposal_sent
     * - negotiation
     * - won
     * - lost
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        // Get all leads grouped by status
        $leadsByStatus = [
            'inquiry' => Lead::where('user_id', $user->id)
                ->where('status', 'inquiry')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'qualified' => Lead::where('user_id', $user->id)
                ->where('status', 'qualified')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'proposal_sent' => Lead::where('user_id', $user->id)
                ->where('status', 'proposal_sent')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'negotiation' => Lead::where('user_id', $user->id)
                ->where('status', 'negotiation')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'won' => Lead::where('user_id', $user->id)
                ->where('status', 'won')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
            'lost' => Lead::where('user_id', $user->id)
                ->where('status', 'lost')
                ->with(['sourcePlatform', 'sourceContent', 'sourcePortfolioItem'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
        ];

        // Calculate summary statistics
        $totalLeads = Lead::where('user_id', $user->id)->count();
        $activeLeads = Lead::where('user_id', $user->id)
            ->whereIn('status', ['inquiry', 'qualified', 'proposal_sent', 'negotiation'])
            ->count();
        $wonLeads = Lead::where('user_id', $user->id)
            ->where('status', 'won')
            ->count();
        $totalPipelineValue = Lead::where('user_id', $user->id)
            ->whereIn('status', ['qualified', 'proposal_sent', 'negotiation'])
            ->sum('value');

        return view('leads.index', compact('leadsByStatus', 'totalLeads', 'activeLeads', 'wonLeads', 'totalPipelineValue'));
    }

    /**
     * Show the form to create a new lead WITH ATTRIBUTION.
     *
     * Critical: Must track platform, content, and portfolio attribution.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $user = Auth::user();

        // Get available platforms, content, and portfolio items for attribution
        $platforms = Platform::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $contentItems = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with('platform')
            ->orderBy('published_at', 'desc')
            ->limit(100)
            ->get();

        $portfolioItems = PortfolioItem::where('user_id', $user->id)
            ->orderBy('is_featured', 'desc')
            ->orderBy('published_at', 'desc')
            ->get();

        return view('leads.create', compact('platforms', 'contentItems', 'portfolioItems'));
    }

    /**
     * Store a newly created lead with validation and attribution.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            // Lead Information
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'inquiry_type' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'consultation', 'other'
            ])],
            'budget_range' => 'nullable|string|max:100',
            'value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',

            // Attribution - This is critical!
            'source_platform_id' => 'nullable|exists:platforms,id',
            'source_content_id' => 'nullable|exists:content_items,id',
            'source_portfolio_item_id' => 'nullable|exists:portfolio_items,id',

            // Status and Qualification
            'status' => ['nullable', 'string', Rule::in([
                'inquiry', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'
            ])],
            'ideal_client_fit_score' => 'nullable|integer|min:0|max:100',
            'contacted_at' => 'nullable|date',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['status'] = $validated['status'] ?? 'inquiry';

        // If contacted_at is not set but status is beyond inquiry, set it to now
        if (!isset($validated['contacted_at']) && $validated['status'] !== 'inquiry') {
            $validated['contacted_at'] = now();
        }

        $lead = Lead::create($validated);

        return redirect()
            ->route('leads.show', $lead->id)
            ->with('success', 'Lead created successfully with attribution tracking!');
    }

    /**
     * Display the specified lead with details.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $lead = Lead::where('user_id', Auth::id())
            ->with([
                'sourcePlatform',
                'sourceContent.platform',
                'sourcePortfolioItem',
                'projects.clientRelationship'
            ])
            ->findOrFail($id);

        return view('leads.show', compact('lead'));
    }

    /**
     * Show the form to edit a lead.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $user = Auth::user();

        $lead = Lead::where('user_id', $user->id)->findOrFail($id);

        // Get available platforms, content, and portfolio items for attribution
        $platforms = Platform::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $contentItems = ContentItem::whereHas('platform', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with('platform')
            ->orderBy('published_at', 'desc')
            ->limit(100)
            ->get();

        $portfolioItems = PortfolioItem::where('user_id', $user->id)
            ->orderBy('is_featured', 'desc')
            ->orderBy('published_at', 'desc')
            ->get();

        return view('leads.edit', compact('lead', 'platforms', 'contentItems', 'portfolioItems'));
    }

    /**
     * Update the specified lead.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $lead = Lead::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            // Lead Information
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'inquiry_type' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'consultation', 'other'
            ])],
            'budget_range' => 'nullable|string|max:100',
            'value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',

            // Attribution
            'source_platform_id' => 'nullable|exists:platforms,id',
            'source_content_id' => 'nullable|exists:content_items,id',
            'source_portfolio_item_id' => 'nullable|exists:portfolio_items,id',

            // Status and Qualification
            'status' => ['required', 'string', Rule::in([
                'inquiry', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'
            ])],
            'ideal_client_fit_score' => 'nullable|integer|min:0|max:100',
            'contacted_at' => 'nullable|date',
        ]);

        $lead->update($validated);

        return redirect()
            ->route('leads.show', $lead->id)
            ->with('success', 'Lead updated successfully!');
    }

    /**
     * Delete the specified lead.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $lead = Lead::where('user_id', Auth::id())->findOrFail($id);

        $lead->delete();

        return redirect()
            ->route('leads.index')
            ->with('success', 'Lead deleted successfully!');
    }

    /**
     * Quick status update for kanban board drag-and-drop.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, $id)
    {
        $lead = Lead::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                'inquiry', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'
            ])],
        ]);

        $lead->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lead status updated successfully!',
            'lead' => $lead
        ]);
    }
}
