<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Lead;
use App\Models\Project;
use App\Models\ContentItem;
use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Display a list of generated reports.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        $reports = Report::where('user_id', $user->id)
            ->orderBy('generated_at', 'desc')
            ->paginate(20);

        return view('reports.index', compact('reports'));
    }

    /**
     * Display a specific report.
     *
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $report = Report::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('reports.show', compact('report'));
    }

    /**
     * Generate a custom report based on user parameters.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in([
                'weekly', 'monthly', 'quarterly', 'yearly', 'custom'
            ])],
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);

        $user = Auth::user();
        $dateFrom = Carbon::parse($validated['date_from']);
        $dateTo = Carbon::parse($validated['date_to']);

        // Generate report data
        $reportData = $this->compileReportData($user->id, $dateFrom, $dateTo);

        // Create report title based on type
        $title = $this->generateReportTitle($validated['type'], $dateFrom, $dateTo);

        // Store the report
        $report = Report::create([
            'user_id' => $user->id,
            'type' => $validated['type'],
            'title' => $title,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'data' => $reportData,
            'generated_at' => now(),
        ]);

        return redirect()
            ->route('reports.show', $report->id)
            ->with('success', 'Report generated successfully!');
    }

    /**
     * Compile comprehensive report data for a given time period.
     *
     * @param int $userId
     * @param Carbon $dateFrom
     * @param Carbon $dateTo
     * @return array
     */
    private function compileReportData(int $userId, Carbon $dateFrom, Carbon $dateTo): array
    {
        // Lead metrics
        $totalLeads = Lead::where('user_id', $userId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->count();

        $qualifiedLeads = Lead::where('user_id', $userId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->whereIn('status', ['qualified', 'proposal_sent', 'negotiation', 'won'])
            ->count();

        $wonLeads = Lead::where('user_id', $userId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'won')
            ->count();

        $conversionRate = $qualifiedLeads > 0
            ? round(($wonLeads / $qualifiedLeads) * 100, 1)
            : 0;

        // Project metrics
        $completedProjects = Project::where('user_id', $userId)
            ->whereBetween('completed_at', [$dateFrom, $dateTo])
            ->count();

        $totalRevenue = Project::where('user_id', $userId)
            ->whereBetween('completed_at', [$dateFrom, $dateTo])
            ->sum('value');

        // Content metrics
        $contentPublished = ContentItem::whereHas('platform', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
            ->whereBetween('published_at', [$dateFrom, $dateTo])
            ->count();

        // Leads by platform
        $leadsByPlatform = Lead::where('user_id', $userId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->whereNotNull('source_platform_id')
            ->selectRaw('source_platform_id, COUNT(*) as count')
            ->groupBy('source_platform_id')
            ->with('sourcePlatform')
            ->get()
            ->map(function ($lead) {
                return [
                    'platform' => $lead->sourcePlatform?->name ?? 'Unknown',
                    'count' => $lead->count,
                ];
            })->toArray();

        // Top performing portfolio items
        $topPortfolioItems = PortfolioItem::where('user_id', $userId)
            ->withCount(['leads' => function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('created_at', [$dateFrom, $dateTo]);
            }])
            ->orderBy('leads_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'title' => $item->project_title,
                    'leads_generated' => $item->leads_count,
                ];
            })->toArray();

        return [
            'period' => [
                'from' => $dateFrom->toDateString(),
                'to' => $dateTo->toDateString(),
                'days' => $dateFrom->diffInDays($dateTo) + 1,
            ],
            'leads' => [
                'total' => $totalLeads,
                'qualified' => $qualifiedLeads,
                'won' => $wonLeads,
                'conversion_rate' => $conversionRate,
                'by_platform' => $leadsByPlatform,
            ],
            'projects' => [
                'completed' => $completedProjects,
                'total_revenue' => $totalRevenue,
                'average_value' => $completedProjects > 0
                    ? round($totalRevenue / $completedProjects, 2)
                    : 0,
            ],
            'content' => [
                'published' => $contentPublished,
            ],
            'portfolio' => [
                'top_performers' => $topPortfolioItems,
            ],
        ];
    }

    /**
     * Generate a human-readable title for the report.
     *
     * @param string $type
     * @param Carbon $dateFrom
     * @param Carbon $dateTo
     * @return string
     */
    private function generateReportTitle(string $type, Carbon $dateFrom, Carbon $dateTo): string
    {
        switch ($type) {
            case 'weekly':
                return "Weekly Report - Week of " . $dateFrom->format('M d, Y');
            case 'monthly':
                return "Monthly Report - " . $dateFrom->format('F Y');
            case 'quarterly':
                return "Quarterly Report - Q" . $dateFrom->quarter . " " . $dateFrom->year;
            case 'yearly':
                return "Annual Report - " . $dateFrom->year;
            default:
                return "Custom Report - " . $dateFrom->format('M d') . " to " . $dateTo->format('M d, Y');
        }
    }
}
