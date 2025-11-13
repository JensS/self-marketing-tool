<?php

namespace App\Services\Analytics;

use App\Models\ClientRelationship;
use App\Models\Project;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Client Relationship Analyzer
 *
 * Analyzes client relationships to maximize lifetime value.
 *
 * Key insights:
 * - Repeat clients vs. one-off clients
 * - Client lifetime value (CLV)
 * - Dormant high-value clients needing re-engagement
 * - Referral sources and patterns
 * - Average time between repeat projects
 *
 * Business principle: Repeat clients are 5-10x more valuable than new clients.
 * One loyal client is worth more than 10 one-off projects.
 */
class ClientRelationshipAnalyzer
{
    /**
     * Analyze client lifetime value for a user.
     *
     * Calculates and ranks clients by total lifetime value, repeat rate,
     * and relationship health.
     *
     * @param User $user User to analyze clients for
     * @return array Client lifetime value analysis
     */
    public function analyzeClientLifetimeValue(User $user): array
    {
        Log::info('Analyzing client lifetime value', ['user_id' => $user->id]);

        $clients = ClientRelationship::where('user_id', $user->id)
            ->with(['projects'])
            ->get();

        if ($clients->isEmpty()) {
            return [
                'total_clients' => 0,
                'clients' => [],
                'summary' => [
                    'total_lifetime_value' => 0,
                    'repeat_client_count' => 0,
                    'repeat_client_rate' => 0,
                    'average_clv' => 0,
                    'top_client' => null,
                ],
            ];
        }

        // Calculate metrics for each client
        $analyzedClients = $clients->map(function ($client) {
            return $this->calculateClientMetrics($client);
        });

        // Sort by lifetime value (descending)
        $sortedClients = $analyzedClients->sortByDesc('lifetime_value')->values();

        // Calculate summary statistics
        $repeatClients = $sortedClients->where('is_repeat_client', true);

        $summary = [
            'total_lifetime_value' => $sortedClients->sum('lifetime_value'),
            'repeat_client_count' => $repeatClients->count(),
            'repeat_client_rate' => $clients->count() > 0
                ? round(($repeatClients->count() / $clients->count()) * 100, 1)
                : 0,
            'average_clv' => $sortedClients->avg('lifetime_value'),
            'average_projects_per_client' => $sortedClients->avg('total_projects'),
            'top_client' => $sortedClients->first(),
            'repeat_client_revenue' => $repeatClients->sum('lifetime_value'),
            'one_off_client_revenue' => $sortedClients->where('is_repeat_client', false)->sum('lifetime_value'),
        ];

        Log::info('Client lifetime value analyzed', [
            'user_id' => $user->id,
            'total_clients' => $clients->count(),
            'repeat_clients' => $repeatClients->count(),
            'total_clv' => $summary['total_lifetime_value'],
        ]);

        return [
            'total_clients' => $clients->count(),
            'clients' => $sortedClients->toArray(),
            'summary' => $summary,
        ];
    }

    /**
     * Calculate detailed metrics for a single client relationship.
     *
     * @param ClientRelationship $client Client relationship to analyze
     * @return array Client metrics
     */
    protected function calculateClientMetrics(ClientRelationship $client): array
    {
        $projects = $client->projects;
        $totalProjects = $projects->count();
        $wonProjects = $projects->where('status', 'won');

        $lifetimeValue = $wonProjects->sum('value');
        $averageProjectValue = $wonProjects->count() > 0
            ? $lifetimeValue / $wonProjects->count()
            : 0;

        $isRepeatClient = $totalProjects >= 2;

        // Calculate days between projects (for repeat clients)
        $daysBetweenProjects = null;
        if ($isRepeatClient) {
            $daysBetweenProjects = $this->calculateAverageDaysBetweenProjects($wonProjects);
        }

        // Calculate days since last project
        $daysSinceLastProject = null;
        if ($client->last_project_date) {
            $daysSinceLastProject = now()->diffInDays($client->last_project_date);
        }

        // Determine relationship health status
        $relationshipHealth = $this->assessRelationshipHealth(
            $client,
            $daysSinceLastProject,
            $isRepeatClient
        );

        // Calculate referral value
        $referralValue = $client->referrals_given_count * $averageProjectValue;

        return [
            'id' => $client->id,
            'client_name' => $client->client_name,
            'client_company' => $client->client_company,
            'client_email' => $client->client_email,

            // Lifetime value metrics
            'lifetime_value' => (float) $lifetimeValue,
            'total_projects' => $totalProjects,
            'won_projects' => $wonProjects->count(),
            'average_project_value' => (float) $averageProjectValue,

            // Repeat client analysis
            'is_repeat_client' => $isRepeatClient,
            'average_days_between_projects' => $daysBetweenProjects,
            'days_since_last_project' => $daysSinceLastProject,

            // Relationship status
            'relationship_status' => $client->relationship_status,
            'relationship_health' => $relationshipHealth,

            // Dates
            'first_project_date' => $client->first_project_date?->toDateString(),
            'last_project_date' => $client->last_project_date?->toDateString(),

            // Referrals
            'referrals_given_count' => $client->referrals_given_count,
            'referral_value' => (float) $referralValue,

            // Priority score (for sorting and todo generation)
            'priority_score' => $this->calculateClientPriorityScore(
                $lifetimeValue,
                $isRepeatClient,
                $daysSinceLastProject,
                $client->referrals_given_count
            ),
        ];
    }

    /**
     * Calculate average days between projects for a client.
     *
     * @param Collection $projects Client's won projects
     * @return int|null Average days between projects
     */
    protected function calculateAverageDaysBetweenProjects(Collection $projects): ?int
    {
        if ($projects->count() < 2) {
            return null;
        }

        $sortedProjects = $projects->sortBy('completed_at')->values();
        $gaps = [];

        for ($i = 1; $i < $sortedProjects->count(); $i++) {
            $prevDate = $sortedProjects[$i - 1]->completed_at ?? $sortedProjects[$i - 1]->created_at;
            $currentDate = $sortedProjects[$i]->completed_at ?? $sortedProjects[$i]->created_at;

            if ($prevDate && $currentDate) {
                $gaps[] = $prevDate->diffInDays($currentDate);
            }
        }

        return !empty($gaps) ? (int) round(array_sum($gaps) / count($gaps)) : null;
    }

    /**
     * Assess relationship health based on activity and patterns.
     *
     * @param ClientRelationship $client Client relationship
     * @param int|null $daysSinceLastProject Days since last project
     * @param bool $isRepeatClient Is this a repeat client
     * @return string Health status (excellent, good, at_risk, dormant)
     */
    protected function assessRelationshipHealth(
        ClientRelationship $client,
        ?int $daysSinceLastProject,
        bool $isRepeatClient
    ): string {
        // Active relationship
        if ($client->relationship_status !== 'active') {
            return 'inactive';
        }

        if (!$daysSinceLastProject) {
            return 'new';
        }

        // Recent project (< 3 months) = excellent
        if ($daysSinceLastProject < 90) {
            return 'excellent';
        }

        // 3-6 months for repeat client = good
        if ($daysSinceLastProject < 180 && $isRepeatClient) {
            return 'good';
        }

        // 6-12 months = at risk
        if ($daysSinceLastProject < 365) {
            return 'at_risk';
        }

        // 12+ months = dormant
        return 'dormant';
    }

    /**
     * Calculate client priority score for maintenance todos.
     *
     * Higher score = higher priority for outreach.
     *
     * @param float $lifetimeValue Client lifetime value
     * @param bool $isRepeatClient Is repeat client
     * @param int|null $daysSinceLastProject Days since last project
     * @param int $referralsGiven Number of referrals given
     * @return float Priority score
     */
    protected function calculateClientPriorityScore(
        float $lifetimeValue,
        bool $isRepeatClient,
        ?int $daysSinceLastProject,
        int $referralsGiven
    ): float {
        $score = 0;

        // Lifetime value component (up to 50 points)
        $score += min($lifetimeValue / 1000, 50);

        // Repeat client bonus (20 points)
        if ($isRepeatClient) {
            $score += 20;
        }

        // Dormancy penalty/urgency boost
        if ($daysSinceLastProject) {
            if ($daysSinceLastProject > 180 && $daysSinceLastProject < 365) {
                // At risk - high priority
                $score += 30;
            } elseif ($daysSinceLastProject >= 365) {
                // Dormant but valuable - medium priority
                $score += 15;
            }
        }

        // Referral bonus (5 points per referral)
        $score += $referralsGiven * 5;

        return round($score, 2);
    }

    /**
     * Identify dormant clients that need re-engagement.
     *
     * Returns high-value clients who haven't had a project in 6+ months.
     *
     * @param User $user User to analyze
     * @return Collection Dormant clients
     */
    public function identifyDormantClients(User $user): Collection
    {
        $analysis = $this->analyzeClientLifetimeValue($user);
        $clients = collect($analysis['clients']);

        return $clients->filter(function ($client) {
            return $client['relationship_health'] === 'dormant' &&
                   $client['lifetime_value'] > 1000 &&
                   $client['relationship_status'] === 'active';
        })->sortByDesc('priority_score');
    }

    /**
     * Generate maintenance todos for client relationships.
     *
     * Creates todos for:
     * - Dormant high-value clients
     * - At-risk repeat clients
     * - Clients who gave referrals (thank you notes)
     *
     * @param User $user User to generate todos for
     * @return void
     */
    public function generateMaintenanceTodos(User $user): void
    {
        Log::info('Generating client maintenance todos', ['user_id' => $user->id]);

        $analysis = $this->analyzeClientLifetimeValue($user);
        $clients = collect($analysis['clients']);

        $todosCreated = 0;

        // Dormant high-value clients
        $dormantClients = $clients->where('relationship_health', 'dormant')
            ->where('lifetime_value', '>', 5000)
            ->where('relationship_status', 'active');

        foreach ($dormantClients as $client) {
            $existing = Todo::where('user_id', $user->id)
                ->where('title', 'like', "%{$client['client_name']}%")
                ->where('status', 'pending')
                ->exists();

            if (!$existing) {
                Todo::create([
                    'user_id' => $user->id,
                    'source_type' => 'ai_generated',
                    'title' => "Reach out to {$client['client_name']} (dormant high-value client)",
                    'description' => "Client has generated \${$client['lifetime_value']} in revenue but no project in {$client['days_since_last_project']} days. Send a check-in email.",
                    'category' => 'client_relationship',
                    'priority' => 'high',
                    'status' => 'pending',
                    'due_date' => now()->addDays(3),
                ]);
                $todosCreated++;
            }
        }

        // At-risk repeat clients
        $atRiskClients = $clients->where('relationship_health', 'at_risk')
            ->where('is_repeat_client', true);

        foreach ($atRiskClients as $client) {
            $existing = Todo::where('user_id', $user->id)
                ->where('title', 'like', "%{$client['client_name']}%")
                ->where('status', 'pending')
                ->exists();

            if (!$existing) {
                Todo::create([
                    'user_id' => $user->id,
                    'source_type' => 'ai_generated',
                    'title' => "Check in with repeat client {$client['client_name']}",
                    'description' => "Repeat client ({$client['total_projects']} projects, \${$client['lifetime_value']} CLV). Last project {$client['days_since_last_project']} days ago.",
                    'category' => 'client_relationship',
                    'priority' => 'medium',
                    'status' => 'pending',
                    'due_date' => now()->addWeek(),
                ]);
                $todosCreated++;
            }
        }

        // Clients with referrals (gratitude outreach)
        $referringClients = $clients->where('referrals_given_count', '>', 0)
            ->where('days_since_last_project', '<', 90);

        foreach ($referringClients as $client) {
            $existing = Todo::where('user_id', $user->id)
                ->where('title', 'like', "%thank%{$client['client_name']}%")
                ->where('status', 'pending')
                ->exists();

            if (!$existing && $client['referrals_given_count'] > 0) {
                Todo::create([
                    'user_id' => $user->id,
                    'source_type' => 'ai_generated',
                    'title' => "Thank {$client['client_name']} for {$client['referrals_given_count']} referral(s)",
                    'description' => "This client has referred {$client['referrals_given_count']} other clients. Send a thank you note or small gift.",
                    'category' => 'client_relationship',
                    'priority' => 'medium',
                    'status' => 'pending',
                    'due_date' => now()->addDays(5),
                ]);
                $todosCreated++;
            }
        }

        Log::info('Client maintenance todos generated', [
            'user_id' => $user->id,
            'todos_created' => $todosCreated,
        ]);
    }

    /**
     * Calculate repeat vs. one-off client value comparison.
     *
     * Shows the business value difference between repeat and one-off clients.
     *
     * @param User $user User to analyze
     * @return array Comparison data
     */
    public function compareRepeatVsOneOffClients(User $user): array
    {
        $analysis = $this->analyzeClientLifetimeValue($user);
        $clients = collect($analysis['clients']);

        $repeatClients = $clients->where('is_repeat_client', true);
        $oneOffClients = $clients->where('is_repeat_client', false);

        return [
            'repeat_clients' => [
                'count' => $repeatClients->count(),
                'total_revenue' => $repeatClients->sum('lifetime_value'),
                'average_clv' => $repeatClients->avg('lifetime_value'),
                'average_projects' => $repeatClients->avg('total_projects'),
            ],
            'one_off_clients' => [
                'count' => $oneOffClients->count(),
                'total_revenue' => $oneOffClients->sum('lifetime_value'),
                'average_clv' => $oneOffClients->avg('lifetime_value'),
                'average_projects' => $oneOffClients->avg('total_projects'),
            ],
            'insights' => [
                'clv_multiplier' => $repeatClients->avg('lifetime_value') > 0 && $oneOffClients->avg('lifetime_value') > 0
                    ? round($repeatClients->avg('lifetime_value') / $oneOffClients->avg('lifetime_value'), 1)
                    : 0,
                'repeat_client_percentage' => $clients->count() > 0
                    ? round(($repeatClients->count() / $clients->count()) * 100, 1)
                    : 0,
            ],
        ];
    }

    /**
     * Get relationship health metrics for a user.
     *
     * Returns high-level metrics about client relationship health.
     *
     * @param string $userId User ID
     * @return array Relationship health metrics
     */
    public function getRelationshipHealthMetrics(string $userId): array
    {
        $user = User::find($userId);

        if (!$user) {
            return [
                'total_clients' => 0,
                'repeat_clients' => 0,
                'dormant_clients' => 0,
                'total_lifetime_value' => 0,
                'repeat_client_rate' => 0,
            ];
        }

        $analysis = $this->analyzeClientLifetimeValue($user);
        $dormantClients = $this->identifyDormantClients($user);

        return [
            'total_clients' => $analysis['total_clients'],
            'repeat_clients' => $analysis['summary']['repeat_client_count'],
            'dormant_clients' => $dormantClients->count(),
            'total_lifetime_value' => $analysis['summary']['total_lifetime_value'],
            'repeat_client_rate' => $analysis['summary']['repeat_client_rate'],
            'average_clv' => $analysis['summary']['average_clv'] ?? 0,
            'top_client' => $analysis['summary']['top_client'] ?? null,
        ];
    }

    /**
     * Identify clients at risk of being lost.
     *
     * Returns clients who haven't had a project recently and may need re-engagement.
     *
     * @param string $userId User ID
     * @return Collection At-risk clients
     */
    public function identifyAtRiskClients(string $userId): Collection
    {
        $user = User::find($userId);

        if (!$user) {
            return collect([]);
        }

        $analysis = $this->analyzeClientLifetimeValue($user);
        $clients = collect($analysis['clients']);

        // Identify clients at risk based on:
        // 1. High-value clients (CLV > average) with no recent projects
        // 2. Repeat clients who haven't worked with us in 6+ months
        // 3. Clients marked as 'at_risk' status
        $averageCLV = $clients->avg('lifetime_value') ?? 0;

        return $clients->filter(function ($client) use ($averageCLV) {
            // High-value client inactive for 120+ days
            if ($client['lifetime_value'] > $averageCLV && $client['days_since_last_project'] > 120) {
                return true;
            }

            // Repeat client inactive for 180+ days
            if ($client['is_repeat_client'] && $client['days_since_last_project'] > 180) {
                return true;
            }

            // Client explicitly marked as at risk
            if (isset($client['relationship_status']) && $client['relationship_status'] === 'at_risk') {
                return true;
            }

            return false;
        });
    }

    /**
     * Analyze a specific client relationship in detail.
     *
     * @param int $clientId Client relationship ID
     * @return array Client relationship analysis
     */
    public function analyzeClientRelationship(int $clientId): array
    {
        $client = ClientRelationship::with(['projects'])->find($clientId);

        if (!$client) {
            return [
                'error' => 'Client not found',
            ];
        }

        $projects = $client->projects;
        $wonProjects = $projects->where('status', 'won');

        // Calculate metrics
        $totalValue = $wonProjects->sum('value');
        $averageProjectValue = $wonProjects->count() > 0 ? $totalValue / $wonProjects->count() : 0;

        // Calculate average time between projects
        $avgTimeBetweenProjects = null;
        if ($wonProjects->count() > 1) {
            $sortedProjects = $wonProjects->sortBy('started_at')->values();
            $totalDays = 0;
            for ($i = 1; $i < $sortedProjects->count(); $i++) {
                $totalDays += $sortedProjects[$i]->started_at->diffInDays($sortedProjects[$i - 1]->started_at);
            }
            $avgTimeBetweenProjects = round($totalDays / ($sortedProjects->count() - 1));
        }

        // Determine relationship health
        $daysSinceLastProject = $client->last_project_date ? now()->diffInDays($client->last_project_date) : null;
        $relationshipHealth = 'unknown';

        if ($daysSinceLastProject === null) {
            $relationshipHealth = 'no_projects';
        } elseif ($daysSinceLastProject < 90) {
            $relationshipHealth = 'active';
        } elseif ($daysSinceLastProject < 180) {
            $relationshipHealth = 'cooling';
        } elseif ($daysSinceLastProject < 365) {
            $relationshipHealth = 'at_risk';
        } else {
            $relationshipHealth = 'dormant';
        }

        return [
            'total_projects' => $projects->count(),
            'won_projects' => $wonProjects->count(),
            'total_value' => $totalValue,
            'average_project_value' => round($averageProjectValue, 2),
            'average_time_between_projects_days' => $avgTimeBetweenProjects,
            'days_since_last_project' => $daysSinceLastProject,
            'relationship_health' => $relationshipHealth,
            'is_repeat_client' => $client->total_projects_count > 1,
            'referrals_given' => $client->referrals_given_count ?? 0,
            'first_project_date' => $client->first_project_date?->toDateString(),
            'last_project_date' => $client->last_project_date?->toDateString(),
        ];
    }
}
