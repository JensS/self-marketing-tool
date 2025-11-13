<?php

namespace App\Http\Controllers;

use App\Models\ClientRelationship;
use App\Services\Analytics\ClientRelationshipAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /**
     * Display the client relationship dashboard with LTV rankings.
     *
     * Shows clients ranked by lifetime value, relationship health,
     * and identifies opportunities for repeat business.
     *
     * @param ClientRelationshipAnalyzer $analyzer
     * @return \Illuminate\View\View
     */
    public function index(ClientRelationshipAnalyzer $analyzer)
    {
        $user = Auth::user();

        // Get all clients with their relationships
        $clients = ClientRelationship::where('user_id', $user->id)
            ->with(['projects'])
            ->orderBy('total_value', 'desc')
            ->get();

        // Get relationship health metrics
        $healthMetrics = $analyzer->getRelationshipHealthMetrics($user->id);

        // Identify clients at risk (haven't had a project in a while)
        $clientsAtRisk = $analyzer->identifyAtRiskClients($user->id);

        // Get top clients by LTV
        $topClientsByLTV = $clients->sortByDesc('total_value')->take(10);

        // Get repeat business opportunities
        $repeatOpportunities = $clients->filter(function ($client) {
            return $client->total_projects_count >= 1 &&
                   $client->last_project_date &&
                   $client->last_project_date->diffInDays(now()) > 90;
        })->take(5);

        // Calculate summary statistics
        $totalClients = $clients->count();
        $activeClients = $clients->where('relationship_status', 'active')->count();
        $totalLifetimeValue = $clients->sum('total_value');
        $averageProjectsPerClient = $totalClients > 0
            ? round($clients->sum('total_projects_count') / $totalClients, 1)
            : 0;

        return view('clients.index', compact(
            'clients',
            'healthMetrics',
            'clientsAtRisk',
            'topClientsByLTV',
            'repeatOpportunities',
            'totalClients',
            'activeClients',
            'totalLifetimeValue',
            'averageProjectsPerClient'
        ));
    }

    /**
     * Display a single client with full history.
     *
     * @param int $id
     * @param ClientRelationshipAnalyzer $analyzer
     * @return \Illuminate\View\View
     */
    public function show($id, ClientRelationshipAnalyzer $analyzer)
    {
        $client = ClientRelationship::where('user_id', Auth::id())
            ->with(['projects.lead'])
            ->findOrFail($id);

        // Get detailed analytics for this client
        $clientAnalytics = $analyzer->analyzeClientRelationship($id);

        // Get project history
        $projects = $client->projects()
            ->with('lead')
            ->orderBy('started_at', 'desc')
            ->get();

        return view('clients.show', compact('client', 'clientAnalytics', 'projects'));
    }

    /**
     * Show the form to add a new client.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('clients.create');
    }

    /**
     * Store a newly created client.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'client_company' => 'nullable|string|max:255',
            'first_project_date' => 'nullable|date',
            'last_project_date' => 'nullable|date|after_or_equal:first_project_date',
            'total_projects_count' => 'nullable|integer|min:0',
            'total_value' => 'nullable|numeric|min:0',
            'average_time_between_projects' => 'nullable|integer|min:0',
            'referrals_given_count' => 'nullable|integer|min:0',
            'relationship_status' => ['nullable', 'string', Rule::in([
                'active', 'inactive', 'at_risk', 'lost'
            ])],
            'notes' => 'nullable|string',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['relationship_status'] = $validated['relationship_status'] ?? 'active';

        $client = ClientRelationship::create($validated);

        return redirect()
            ->route('clients.show', $client->id)
            ->with('success', 'Client relationship created successfully!');
    }

    /**
     * Show the form to edit a client.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $client = ClientRelationship::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('clients.edit', compact('client'));
    }

    /**
     * Update the specified client.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $client = ClientRelationship::where('user_id', Auth::id())
            ->findOrFail($id);

        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_email' => 'nullable|email|max:255',
            'client_company' => 'nullable|string|max:255',
            'first_project_date' => 'nullable|date',
            'last_project_date' => 'nullable|date|after_or_equal:first_project_date',
            'total_projects_count' => 'nullable|integer|min:0',
            'total_value' => 'nullable|numeric|min:0',
            'average_time_between_projects' => 'nullable|integer|min:0',
            'referrals_given_count' => 'nullable|integer|min:0',
            'relationship_status' => ['required', 'string', Rule::in([
                'active', 'inactive', 'at_risk', 'lost'
            ])],
            'notes' => 'nullable|string',
        ]);

        $client->update($validated);

        return redirect()
            ->route('clients.show', $client->id)
            ->with('success', 'Client relationship updated successfully!');
    }
}
