<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Lead;
use App\Models\ClientRelationship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /**
     * Display a list of projects.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        $projects = Project::where('user_id', $user->id)
            ->with(['lead', 'clientRelationship'])
            ->orderBy('started_at', 'desc')
            ->paginate(20);

        // Calculate summary statistics
        $totalProjects = Project::where('user_id', $user->id)->count();
        $activeProjects = Project::where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->count();
        $completedProjects = Project::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();
        $totalRevenue = Project::where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('value');

        return view('projects.index', compact('projects', 'totalProjects', 'activeProjects', 'completedProjects', 'totalRevenue'));
    }

    /**
     * Show the form to create a new project.
     *
     * Projects can be linked to leads for attribution tracking.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $user = Auth::user();

        // Get available leads (won leads) and client relationships
        $leads = Lead::where('user_id', $user->id)
            ->where('status', 'won')
            ->whereDoesntHave('projects') // Only show leads without projects
            ->orderBy('created_at', 'desc')
            ->get();

        $clientRelationships = ClientRelationship::where('user_id', $user->id)
            ->orderBy('client_name')
            ->get();

        return view('projects.create', compact('leads', 'clientRelationships'));
    }

    /**
     * Store a newly created project.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'lead_id' => 'nullable|exists:leads,id',
            'client_relationship_id' => 'nullable|exists:client_relationships,id',
            'name' => 'required|string|max:255',
            'client_name' => 'required|string|max:255',
            'project_type' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'consultation', 'other'
            ])],
            'value' => 'required|numeric|min:0',
            'is_repeat_client' => 'boolean',
            'referral_source' => 'nullable|string|max:255',
            'marketing_source' => 'nullable|string|max:255',
            'status' => ['nullable', 'string', Rule::in([
                'planned', 'in_progress', 'completed', 'on_hold', 'cancelled'
            ])],
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date|after_or_equal:started_at',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['status'] = $validated['status'] ?? 'planned';

        $project = Project::create($validated);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Project created successfully!');
    }

    /**
     * Display the specified project with details.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $project = Project::where('user_id', Auth::id())
            ->with([
                'lead.sourcePlatform',
                'lead.sourceContent',
                'lead.sourcePortfolioItem',
                'clientRelationship'
            ])
            ->findOrFail($id);

        return view('projects.show', compact('project'));
    }

    /**
     * Show the form to edit a project.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        $user = Auth::user();

        $project = Project::where('user_id', $user->id)->findOrFail($id);

        $leads = Lead::where('user_id', $user->id)
            ->where('status', 'won')
            ->orderBy('created_at', 'desc')
            ->get();

        $clientRelationships = ClientRelationship::where('user_id', $user->id)
            ->orderBy('client_name')
            ->get();

        return view('projects.edit', compact('project', 'leads', 'clientRelationships'));
    }

    /**
     * Update the specified project.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'lead_id' => 'nullable|exists:leads,id',
            'client_relationship_id' => 'nullable|exists:client_relationships,id',
            'name' => 'required|string|max:255',
            'client_name' => 'required|string|max:255',
            'project_type' => ['required', 'string', Rule::in([
                'commercial', 'branded_content', 'music_video', 'documentary',
                'corporate', 'social_media', 'consultation', 'other'
            ])],
            'value' => 'required|numeric|min:0',
            'is_repeat_client' => 'boolean',
            'referral_source' => 'nullable|string|max:255',
            'marketing_source' => 'nullable|string|max:255',
            'status' => ['required', 'string', Rule::in([
                'planned', 'in_progress', 'completed', 'on_hold', 'cancelled'
            ])],
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date|after_or_equal:started_at',
        ]);

        $project->update($validated);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Project updated successfully!');
    }

    /**
     * Delete the specified project.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $project = Project::where('user_id', Auth::id())->findOrFail($id);

        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project deleted successfully!');
    }
}
