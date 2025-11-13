@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('content.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Content
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h1 class="text-3xl font-bold text-white mb-4">{{ $content->title }}</h1>

                @if($content->description)
                    <p class="text-gray-300 mb-6">{{ $content->description }}</p>
                @endif

                @if($content->url)
                    <a href="{{ $content->url }}" target="_blank" class="inline-flex items-center text-blue-400 hover:text-blue-300 mb-6">
                        View Original Content
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                @endif

                <div class="grid grid-cols-3 gap-4 mb-6">
                    <div class="bg-gray-700 rounded-lg p-4 text-center">
                        <p class="text-gray-400 text-sm mb-1">Views</p>
                        <p class="text-2xl font-bold text-white">{{ number_format($content->views ?? 0) }}</p>
                    </div>
                    <div class="bg-gray-700 rounded-lg p-4 text-center">
                        <p class="text-gray-400 text-sm mb-1">Engagements</p>
                        <p class="text-2xl font-bold text-white">{{ number_format($content->engagements ?? 0) }}</p>
                    </div>
                    <div class="bg-gray-700 rounded-lg p-4 text-center">
                        <p class="text-gray-400 text-sm mb-1">Engagement Rate</p>
                        <p class="text-2xl font-bold text-green-400">{{ $content->views > 0 ? number_format(($content->engagements / $content->views) * 100, 1) : 0 }}%</p>
                    </div>
                </div>
            </div>

            @if(isset($attributedLeads) && count($attributedLeads) > 0)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                    <h2 class="text-xl font-semibold text-white mb-4">Attributed Leads</h2>
                    <div class="space-y-3">
                        @foreach($attributedLeads as $lead)
                            <div class="bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-medium">{{ $lead->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $lead->email }}</p>
                                    </div>
                                    @if($lead->estimated_value)
                                        <p class="text-green-400 font-semibold">${{ number_format($lead->estimated_value) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Details</h2>
                <div class="space-y-3">
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Platform</span>
                        <span class="text-white">{{ $content->platform->name ?? 'Unknown' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Published</span>
                        <span class="text-white">{{ $content->published_at ? $content->published_at->format('M d, Y') : 'Not published' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Attributed Leads</span>
                        <span class="text-white font-semibold text-lg">{{ $content->attributed_leads_count ?? 0 }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Performance Chart</h2>
                <div class="relative" style="height: 200px;">
                    <canvas id="contentPerformanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('contentPerformanceChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                datasets: [{
                    label: 'Views',
                    data: [100, 250, 400, {{ $content->views ?? 0 }}],
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: 'rgb(209, 213, 219)' } }
                },
                scales: {
                    y: {
                        ticks: { color: 'rgb(156, 163, 175)' },
                        grid: { color: 'rgba(75, 85, 99, 0.3)' }
                    },
                    x: {
                        ticks: { color: 'rgb(156, 163, 175)' },
                        grid: { color: 'rgba(75, 85, 99, 0.3)' }
                    }
                }
            }
        });
    }
});
</script>
@endsection
