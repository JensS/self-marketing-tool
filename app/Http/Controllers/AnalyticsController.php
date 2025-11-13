<?php

namespace App\Http\Controllers;

use App\Models\Platform;
use App\Models\Metric;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    /**
     * Display the analytics dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get all user platforms
        $platforms = Platform::where('user_id', $user->id)
            ->withCount('metrics')
            ->get();

        // Get selected platform (default to first with metrics, or just first platform)
        $selectedPlatformId = $request->get('platform',
            $platforms->where('metrics_count', '>', 0)->first()?->id ?? $platforms->first()?->id
        );

        $selectedPlatform = $selectedPlatformId
            ? Platform::find($selectedPlatformId)
            : null;

        // Get date range (default to last 30 days)
        $dateFrom = $request->get('date_from', Carbon::now()->subDays(30)->toDateString());
        $dateTo = $request->get('date_to', Carbon::now()->toDateString());

        $metrics = [];
        $metricsSummary = [];

        if ($selectedPlatform) {
            // Get metrics for selected platform and date range
            $metrics = $this->getMetricsData($selectedPlatform->id, $dateFrom, $dateTo);
            $metricsSummary = $this->getMetricsSummary($selectedPlatform->id, $dateFrom, $dateTo);
        }

        return view('analytics.index', compact(
            'platforms',
            'selectedPlatform',
            'dateFrom',
            'dateTo',
            'metrics',
            'metricsSummary'
        ));
    }

    /**
     * Get metrics data for charts.
     *
     * @param int $platformId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    private function getMetricsData(int $platformId, string $dateFrom, string $dateTo): array
    {
        $metricsData = Metric::where('platform_id', $platformId)
            ->whereBetween('recorded_at', [$dateFrom, $dateTo])
            ->orderBy('recorded_at')
            ->get()
            ->groupBy('metric_type');

        $result = [];

        foreach ($metricsData as $metricType => $records) {
            $result[$metricType] = [
                'labels' => $records->pluck('recorded_at')->map(function($date) {
                    return Carbon::parse($date)->format('M d');
                })->toArray(),
                'data' => $records->pluck('value')->toArray(),
                'total' => $records->sum('value'),
                'average' => round($records->avg('value'), 1),
            ];
        }

        return $result;
    }

    /**
     * Get summary statistics for metrics.
     *
     * @param int $platformId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    private function getMetricsSummary(int $platformId, string $dateFrom, string $dateTo): array
    {
        $summary = Metric::where('platform_id', $platformId)
            ->whereBetween('recorded_at', [$dateFrom, $dateTo])
            ->select('metric_type', DB::raw('SUM(value) as total'), DB::raw('AVG(value) as average'))
            ->groupBy('metric_type')
            ->get();

        $result = [];

        foreach ($summary as $item) {
            $result[$item->metric_type] = [
                'total' => $item->total,
                'average' => round($item->average, 1),
                'label' => $this->getMetricLabel($item->metric_type),
            ];
        }

        return $result;
    }

    /**
     * Get human-readable label for metric type.
     *
     * @param string $metricType
     * @return string
     */
    private function getMetricLabel(string $metricType): string
    {
        $labels = [
            'reach' => 'Reach',
            'engagement' => 'Engagement',
            'profile_views' => 'Profile Views',
            'followers_gained' => 'Followers Gained',
            'link_clicks' => 'Link Clicks',
            'impressions' => 'Impressions',
            'likes' => 'Likes',
            'comments' => 'Comments',
            'shares' => 'Shares',
            'views' => 'Views',
            'visits' => 'Visits',
            'actions' => 'Actions',
            'unique_visitors' => 'Unique Visitors',
            'bounce_rate' => 'Bounce Rate',
            'avg_time_on_site' => 'Avg. Time on Site',
        ];

        return $labels[$metricType] ?? ucfirst(str_replace('_', ' ', $metricType));
    }
}
