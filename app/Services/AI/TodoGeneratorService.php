<?php

namespace App\Services\AI;

use App\Models\Lead;
use App\Models\Todo;
use App\Models\User;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use App\Models\ClientRelationship;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;

/**
 * Todo Generator Service
 *
 * Automatically generates actionable todos based on business patterns and deadlines.
 *
 * Types of todos generated:
 * - Lead follow-ups (overdue, scheduled)
 * - Content posting reminders (consistency)
 * - Portfolio updates (outdated items)
 * - Client relationship maintenance
 * - Business opportunity alerts
 *
 * Focus: Todos that directly drive revenue and client relationships.
 */
class TodoGeneratorService
{
    /**
     * Generate weekly todos for a user.
     *
     * Creates a batch of todos at the start of each week based on:
     * - Overdue leads
     * - Scheduled follow-ups
     * - Content calendar gaps
     * - Dormant client relationships
     *
     * @param User $user User to generate todos for
     * @return array Generated todos
     */
    public function generateWeeklyTodos(User $user): array
    {
        Log::info('Generating weekly todos', ['user_id' => $user->id]);

        $todos = [];

        // Generate lead follow-up todos
        $todos = array_merge($todos, $this->generateLeadFollowupTodos($user));

        // Generate content consistency todos
        $todos = array_merge($todos, $this->generateContentConsistencyTodos($user));

        // Generate portfolio update todos
        $todos = array_merge($todos, $this->generatePortfolioUpdateTodos($user));

        // Generate client relationship todos
        $todos = array_merge($todos, $this->generateClientMaintenanceTodos($user));

        // Store todos in database
        $storedTodos = $this->storeTodos($todos, $user);

        Log::info('Weekly todos generated', [
            'user_id' => $user->id,
            'todos_count' => count($storedTodos),
        ]);

        return $storedTodos;
    }

    /**
     * Generate daily todos for a user.
     *
     * Creates quick-action todos for immediate attention:
     * - Today's follow-ups
     * - Hot leads requiring response
     * - Urgent client matters
     *
     * @param User $user User to generate todos for
     * @return array Generated todos
     */
    public function generateDailyTodos(User $user): array
    {
        Log::info('Generating daily todos', ['user_id' => $user->id]);

        $todos = [];

        // Hot leads from yesterday
        $yesterdayLeads = Lead::where('user_id', $user->id)
            ->where('status', 'new')
            ->whereBetween('created_at', [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()])
            ->count();

        if ($yesterdayLeads > 0) {
            $todos[] = [
                'title' => "Follow up on {$yesterdayLeads} new lead(s) from yesterday",
                'description' => "You received {$yesterdayLeads} new lead(s) yesterday that need follow-up within 24 hours for best conversion rates.",
                'category' => 'lead_followup',
                'priority' => 'high',
                'due_date' => now()->toDateString(),
            ];
        }

        // Overdue leads
        $overdueLeads = Lead::where('user_id', $user->id)
            ->where('status', 'contacted')
            ->where('contacted_at', '<', now()->subDays(3))
            ->count();

        if ($overdueLeads > 0) {
            $todos[] = [
                'title' => "Check on {$overdueLeads} lead(s) - no response in 3+ days",
                'description' => "These leads haven't responded in over 3 days. Send a gentle follow-up or move them to 'nurture' status.",
                'category' => 'lead_followup',
                'priority' => 'high',
                'due_date' => now()->toDateString(),
            ];
        }

        // Store todos in database
        $storedTodos = $this->storeTodos($todos, $user);

        Log::info('Daily todos generated', [
            'user_id' => $user->id,
            'todos_count' => count($storedTodos),
        ]);

        return $storedTodos;
    }

    /**
     * Generate lead follow-up todos.
     *
     * @param User $user User to generate todos for
     * @return array Lead follow-up todos
     */
    protected function generateLeadFollowupTodos(User $user): array
    {
        $todos = [];

        // Overdue leads (created > 24 hours ago, still 'new')
        $overdueNewLeads = Lead::where('user_id', $user->id)
            ->where('status', 'new')
            ->where('created_at', '<', now()->subDay())
            ->get();

        foreach ($overdueNewLeads as $lead) {
            $daysOverdue = now()->diffInDays($lead->created_at);
            $todos[] = [
                'title' => "URGENT: Follow up on lead '{$lead->name}' ({$daysOverdue}d overdue)",
                'description' => "Lead from {$lead->source_platform_id} created {$daysOverdue} days ago. Best conversion rates require response within 24 hours. Contact: {$lead->email}",
                'category' => 'lead_followup',
                'priority' => 'high',
                'due_date' => now()->toDateString(),
                'metadata' => [
                    'lead_id' => $lead->id,
                    'days_overdue' => $daysOverdue,
                ],
            ];
        }

        // Leads in 'contacted' status with no follow-up in 7 days
        $stalledLeads = Lead::where('user_id', $user->id)
            ->where('status', 'contacted')
            ->where('contacted_at', '<', now()->subDays(7))
            ->get();

        foreach ($stalledLeads as $lead) {
            $daysSinceContact = now()->diffInDays($lead->contacted_at);
            $todos[] = [
                'title' => "Check on lead '{$lead->name}' - {$daysSinceContact}d since contact",
                'description' => "No follow-up in {$daysSinceContact} days. Send a status check or move to 'nurture' if not responsive.",
                'category' => 'lead_followup',
                'priority' => 'medium',
                'due_date' => now()->addDays(2)->toDateString(),
                'metadata' => [
                    'lead_id' => $lead->id,
                    'days_since_contact' => $daysSinceContact,
                ],
            ];
        }

        // Leads in 'proposal' status > 14 days
        $oldProposals = Lead::where('user_id', $user->id)
            ->where('status', 'proposal')
            ->where('updated_at', '<', now()->subDays(14))
            ->get();

        foreach ($oldProposals as $lead) {
            $todos[] = [
                'title' => "Close or archive proposal for '{$lead->name}'",
                'description' => "Proposal has been pending for 14+ days. Follow up to close or move to 'lost' status.",
                'category' => 'lead_followup',
                'priority' => 'medium',
                'due_date' => now()->addDays(3)->toDateString(),
                'metadata' => [
                    'lead_id' => $lead->id,
                ],
            ];
        }

        return $todos;
    }

    /**
     * Generate content consistency todos.
     *
     * @param User $user User to generate todos for
     * @return array Content consistency todos
     */
    protected function generateContentConsistencyTodos(User $user): array
    {
        $todos = [];

        // Check posting frequency by platform
        $platforms = $user->platforms()->where('is_active', true)->get();

        foreach ($platforms as $platform) {
            $lastContentDate = ContentItem::where('platform_id', $platform->id)
                ->latest('published_at')
                ->value('published_at');

            if (!$lastContentDate) {
                continue;
            }

            $daysSincePost = now()->diffInDays($lastContentDate);

            // Instagram/YouTube should post weekly
            if (in_array($platform->type, ['instagram', 'youtube']) && $daysSincePost > 7) {
                $todos[] = [
                    'title' => "Post new content on {$platform->type} ({$daysSincePost}d since last post)",
                    'description' => "Consistent posting maintains visibility. Your most successful {$platform->type} posts generated leads - keep the momentum.",
                    'category' => 'content_creation',
                    'priority' => $daysSincePost > 14 ? 'high' : 'medium',
                    'due_date' => now()->addDays(2)->toDateString(),
                    'metadata' => [
                        'platform_id' => $platform->id,
                        'days_since_post' => $daysSincePost,
                    ],
                ];
            }

            // Newsletter should go out monthly
            if ($platform->type === 'newsletter' && $daysSincePost > 30) {
                $todos[] = [
                    'title' => "Send newsletter - {$daysSincePost}d since last send",
                    'description' => "Regular newsletter keeps you top-of-mind with past clients and prospects.",
                    'category' => 'content_creation',
                    'priority' => 'medium',
                    'due_date' => now()->addDays(7)->toDateString(),
                    'metadata' => [
                        'platform_id' => $platform->id,
                    ],
                ];
            }
        }

        return $todos;
    }

    /**
     * Generate portfolio update todos.
     *
     * @param User $user User to generate todos for
     * @return array Portfolio update todos
     */
    protected function generatePortfolioUpdateTodos(User $user): array
    {
        $todos = [];

        // Check if portfolio is outdated (oldest featured item > 6 months)
        $oldestFeaturedItem = PortfolioItem::where('user_id', $user->id)
            ->where('is_featured', true)
            ->oldest('published_at')
            ->first();

        if ($oldestFeaturedItem && $oldestFeaturedItem->published_at < now()->subMonths(6)) {
            $monthsOld = now()->diffInMonths($oldestFeaturedItem->published_at);
            $todos[] = [
                'title' => "Update portfolio - oldest featured work is {$monthsOld}mo old",
                'description' => "Add recent work to keep portfolio current. Clients want to see your latest capabilities.",
                'category' => 'portfolio_update',
                'priority' => 'medium',
                'due_date' => now()->addDays(7)->toDateString(),
                'metadata' => [
                    'oldest_item_months' => $monthsOld,
                ],
            ];
        }

        // Check if any portfolio items have incomplete data
        $incompleteItems = PortfolioItem::where('user_id', $user->id)
            ->whereNull('description')
            ->orWhereNull('category')
            ->count();

        if ($incompleteItems > 0) {
            $todos[] = [
                'title' => "Complete {$incompleteItems} portfolio item(s) missing details",
                'description' => "Portfolio items without descriptions or categories don't showcase your expertise effectively.",
                'category' => 'portfolio_update',
                'priority' => 'low',
                'due_date' => now()->addDays(14)->toDateString(),
            ];
        }

        return $todos;
    }

    /**
     * Generate client maintenance todos.
     *
     * @param User $user User to generate todos for
     * @return array Client maintenance todos
     */
    protected function generateClientMaintenanceTodos(User $user): array
    {
        $todos = [];

        // Dormant high-value clients (no project in 6+ months)
        $dormantClients = ClientRelationship::where('user_id', $user->id)
            ->where('relationship_status', 'active')
            ->where('last_project_date', '<', now()->subMonths(6))
            ->where('total_value', '>', 5000) // High-value threshold
            ->get();

        foreach ($dormantClients as $client) {
            $monthsSinceProject = now()->diffInMonths($client->last_project_date);
            $todos[] = [
                'title' => "Reach out to {$client->client_name} ({$monthsSinceProject}mo since last project)",
                'description' => "High-value client (${$client->total_value} total). Check in to stay top-of-mind for their next project.",
                'category' => 'client_relationship',
                'priority' => 'high',
                'due_date' => now()->addDays(3)->toDateString(),
                'metadata' => [
                    'client_relationship_id' => $client->id,
                    'months_dormant' => $monthsSinceProject,
                    'total_value' => $client->total_value,
                ],
            ];
        }

        // Repeat clients worth nurturing (2+ projects, last project < 3 months ago)
        $repeatClients = ClientRelationship::where('user_id', $user->id)
            ->where('relationship_status', 'active')
            ->where('total_projects_count', '>=', 2)
            ->where('last_project_date', '>=', now()->subMonths(3))
            ->get();

        foreach ($repeatClients as $client) {
            $todos[] = [
                'title' => "Send follow-up to repeat client {$client->client_name}",
                'description' => "Repeat client with {$client->total_projects_count} projects. Nurture this relationship - they're your best source of revenue.",
                'category' => 'client_relationship',
                'priority' => 'medium',
                'due_date' => now()->addDays(7)->toDateString(),
                'metadata' => [
                    'client_relationship_id' => $client->id,
                    'total_projects' => $client->total_projects_count,
                ],
            ];
        }

        return $todos;
    }

    /**
     * Store todos in database.
     *
     * Prevents duplicates by checking for existing todos with same title.
     *
     * @param array $todos Generated todos
     * @param User $user User to associate todos with
     * @return array Stored todo models
     */
    protected function storeTodos(array $todos, User $user): array
    {
        $storedTodos = [];

        foreach ($todos as $todoData) {
            try {
                // Check for duplicate
                $existing = Todo::where('user_id', $user->id)
                    ->where('title', $todoData['title'])
                    ->where('status', 'pending')
                    ->first();

                if ($existing) {
                    Log::debug('Skipping duplicate todo', ['title' => $todoData['title']]);
                    continue;
                }

                // Create new todo
                $todo = Todo::create([
                    'user_id' => $user->id,
                    'source_type' => 'ai_generated',
                    'title' => $todoData['title'],
                    'description' => $todoData['description'],
                    'category' => $todoData['category'],
                    'priority' => $todoData['priority'],
                    'status' => 'pending',
                    'due_date' => $todoData['due_date'],
                ]);

                $storedTodos[] = $todo;

            } catch (\Exception $e) {
                Log::error('Failed to store todo', [
                    'todo' => $todoData,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $storedTodos;
    }
}
