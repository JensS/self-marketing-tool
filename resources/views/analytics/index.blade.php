@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">Analytics</h1>
        <p class="text-gray-400 mt-1">Track your platform performance and metrics</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap gap-4">
            <!-- Platform Selector -->
            <div class="flex-1 min-w-[200px]">
                <label for="platform" class="block text-sm font-medium text-gray-300 mb-2">Platform</label>
                <select name="platform" id="platform" onchange="this.form.submit()"
                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @if($platforms->isEmpty())
                        <option value="">No platforms connected</option>
                    @else
                        @foreach($platforms as $platform)
                            <option value="{{ $platform->id }}" {{ $selectedPlatform && $selectedPlatform->id == $platform->id ? 'selected' : '' }}>
                                {{ $platform->name }}
                                @if($platform->metrics_count > 0)
                                    ({{ number_format($platform->metrics_count) }} metrics)
                                @else
                                    (no data yet)
                                @endif
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <!-- Date From -->
            <div class="flex-1 min-w-[150px]">
                <label for="date_from" class="block text-sm font-medium text-gray-300 mb-2">From</label>
                <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}"
                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Date To -->
            <div class="flex-1 min-w-[150px]">
                <label for="date_to" class="block text-sm font-medium text-gray-300 mb-2">To</label>
                <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}"
                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Apply Button -->
            <div class="flex items-end">
                <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Apply
                </button>
            </div>
        </form>
    </div>

    @if($selectedPlatform && !empty($metricsSummary))
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            @foreach($metricsSummary as $metricType => $summary)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-medium text-gray-400">{{ $summary['label'] }}</h3>
                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                    <p class="text-3xl font-bold text-white">{{ number_format($summary['total']) }}</p>
                    <p class="text-sm text-gray-400 mt-1">Avg: {{ number_format($summary['average'], 1) }}/day</p>
                </div>
            @endforeach
        </div>

        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach($metrics as $metricType => $data)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                    <h3 class="text-lg font-semibold text-white mb-4">
                        {{ $metricsSummary[$metricType]['label'] ?? ucfirst(str_replace('_', ' ', $metricType)) }}
                    </h3>
                    <div style="position: relative; height: 250px;">
                        <canvas id="chart-{{ $metricType }}"></canvas>
                    </div>
                </div>
            @endforeach
        </div>

        @if(count($metrics) === 0)
            <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
                <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <h3 class="text-xl font-semibold text-white mb-2">No Metrics in Date Range</h3>
                @if($selectedPlatform->type === 'instagram' && $selectedPlatform->sync_method === 'csv')
                    <p class="text-gray-400 mb-6">Upload Instagram CSV files to import metrics for this platform</p>
                @elseif(in_array($selectedPlatform->type, ['matomo', 'google_analytics', 'youtube']))
                    <p class="text-gray-400 mb-6">Sync this platform to import analytics data, or try adjusting your date range</p>
                @else
                    <p class="text-gray-400 mb-6">Try adjusting your date range or sync this platform to see metrics</p>
                @endif
                <a href="{{ route('platforms.index') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                    Go to Platforms
                </a>
            </div>
        @endif
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Metrics Yet</h3>
            <p class="text-gray-400 mb-6">Upload CSV files from your platforms to see analytics</p>
            <a href="{{ route('platforms.index') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                Go to Platforms
            </a>
        </div>
    @endif
</div>

@if($selectedPlatform && !empty($metrics))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartColors = {
        reach: 'rgb(59, 130, 246)',
        engagement: 'rgb(34, 197, 94)',
        profile_views: 'rgb(168, 85, 247)',
        followers_gained: 'rgb(251, 146, 60)',
        link_clicks: 'rgb(236, 72, 153)',
        impressions: 'rgb(14, 165, 233)',
        likes: 'rgb(239, 68, 68)',
        comments: 'rgb(245, 158, 11)',
        shares: 'rgb(132, 204, 22)',
        views: 'rgb(6, 182, 212)',
        visits: 'rgb(99, 102, 241)',
        actions: 'rgb(16, 185, 129)',
        unique_visitors: 'rgb(139, 92, 246)',
        bounce_rate: 'rgb(239, 68, 68)',
        avg_time_on_site: 'rgb(59, 130, 246)',
    };

    const metricsData = @json($metrics);

    Object.keys(metricsData).forEach(metricType => {
        const data = metricsData[metricType];
        const canvas = document.getElementById(`chart-${metricType}`);

        if (!canvas) return;

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: metricType.replace('_', ' ').toUpperCase(),
                    data: data.data,
                    borderColor: chartColors[metricType] || 'rgb(148, 163, 184)',
                    backgroundColor: (chartColors[metricType] || 'rgb(148, 163, 184)') + '20',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    borderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgb(31, 41, 55)',
                        titleColor: 'rgb(255, 255, 255)',
                        bodyColor: 'rgb(209, 213, 219)',
                        borderColor: 'rgb(75, 85, 99)',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: 'rgb(156, 163, 175)',
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        },
                        grid: {
                            color: 'rgb(55, 65, 81)',
                            drawBorder: false
                        }
                    },
                    x: {
                        ticks: {
                            color: 'rgb(156, 163, 175)',
                            maxRotation: 45,
                            minRotation: 45
                        },
                        grid: {
                            color: 'rgb(55, 65, 81)',
                            drawBorder: false
                        }
                    }
                }
            }
        });
    });
});
</script>
@endif
@endsection
