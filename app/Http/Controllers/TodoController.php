<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use App\Models\AIInsight;
use App\Services\AI\TodoGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TodoController extends Controller
{
    /**
     * Display a combined list of user-created and AI-generated todos.
     *
     * Shows todos organized by priority and category,
     * with the ability to filter and sort.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        // Get all active todos (not completed or dismissed)
        $activeTodos = Todo::where('user_id', $user->id)
            ->where('status', 'pending')
            ->with('sourceInsight')
            ->orderByRaw("CASE
                WHEN priority = 'urgent' THEN 1
                WHEN priority = 'high' THEN 2
                WHEN priority = 'medium' THEN 3
                ELSE 4
            END")
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get completed todos (recent 20)
        $completedTodos = Todo::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('sourceInsight')
            ->orderBy('completed_at', 'desc')
            ->limit(20)
            ->get();

        // Get dismissed todos (recent 10)
        $dismissedTodos = Todo::where('user_id', $user->id)
            ->where('status', 'dismissed')
            ->with('sourceInsight')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();

        // Organize by category
        $todosByCategory = $activeTodos->groupBy('category');

        // Summary statistics
        $totalActive = $activeTodos->count();
        $urgentCount = $activeTodos->where('priority', 'urgent')->count();
        $highPriorityCount = $activeTodos->where('priority', 'high')->count();
        $overdueTodos = $activeTodos->filter(function ($todo) {
            return $todo->due_date && $todo->due_date->isPast();
        })->count();

        // Separate user-created vs AI-generated
        $userTodos = $activeTodos->where('source_type', 'user');
        $aiTodos = $activeTodos->where('source_type', 'ai');

        return view('todos.index', compact(
            'activeTodos',
            'completedTodos',
            'dismissedTodos',
            'todosByCategory',
            'totalActive',
            'urgentCount',
            'highPriorityCount',
            'overdueTodos',
            'userTodos',
            'aiTodos'
        ));
    }

    /**
     * Store a newly created user todo.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => ['required', 'string', Rule::in([
                'follow_up', 'content_creation', 'portfolio_update',
                'networking', 'business_development', 'optimization', 'other'
            ])],
            'priority' => ['nullable', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'due_date' => 'nullable|date',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['source_type'] = 'user';
        $validated['status'] = 'pending';
        $validated['priority'] = $validated['priority'] ?? 'medium';

        $todo = Todo::create($validated);

        return redirect()
            ->route('todos.index')
            ->with('success', 'Todo created successfully!');
    }

    /**
     * Update an existing todo.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $todo = Todo::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => ['required', 'string', Rule::in([
                'follow_up', 'content_creation', 'portfolio_update',
                'networking', 'business_development', 'optimization', 'other'
            ])],
            'priority' => ['required', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'status' => ['required', 'string', Rule::in(['pending', 'completed', 'dismissed'])],
            'due_date' => 'nullable|date',
        ]);

        // If status changed to completed, set completed_at timestamp
        if ($validated['status'] === 'completed' && $todo->status !== 'completed') {
            $validated['completed_at'] = now();
        }

        $todo->update($validated);

        return redirect()
            ->route('todos.index')
            ->with('success', 'Todo updated successfully!');
    }

    /**
     * Delete a todo.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $todo = Todo::where('user_id', Auth::id())->findOrFail($id);

        $todo->delete();

        return redirect()
            ->route('todos.index')
            ->with('success', 'Todo deleted successfully!');
    }

    /**
     * Mark a todo as completed.
     *
     * Quick action for completing todos without editing.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function complete($id)
    {
        $todo = Todo::where('user_id', Auth::id())->findOrFail($id);

        $todo->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        return redirect()
            ->route('todos.index')
            ->with('success', 'Todo marked as completed!');
    }

    /**
     * Dismiss a todo with a reason.
     *
     * For AI-generated todos that aren't relevant or actionable.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function dismiss(Request $request, $id)
    {
        $todo = Todo::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'dismissal_reason' => 'nullable|string|max:500'
        ]);

        $todo->update([
            'status' => 'dismissed',
            'dismissal_reason' => $validated['dismissal_reason'] ?? 'Not relevant'
        ]);

        return redirect()
            ->route('todos.index')
            ->with('success', 'Todo dismissed!');
    }
}
