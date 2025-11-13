@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('reports.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Reports
        </a>
    </div>

    <div class="bg-gray-800 rounded-lg shadow-lg p-8 mb-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-white mb-2">{{ $report->title ?? 'Report' }}</h1>
                <p class="text-gray-400">Generated {{ $report->created_at->format('M d, Y') }}</p>
            </div>
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                Export PDF
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-gray-700 rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">Total ROI</p>
                <p class="text-2xl font-bold text-green-400">{{ $report->total_roi ?? '0' }}%</p>
            </div>
            <div class="bg-gray-700 rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">Total Leads</p>
                <p class="text-2xl font-bold text-white">{{ $report->total_leads ?? 0 }}</p>
            </div>
            <div class="bg-gray-700 rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">Conversion Rate</p>
                <p class="text-2xl font-bold text-white">{{ $report->conversion_rate ?? 0 }}%</p>
            </div>
            <div class="bg-gray-700 rounded-lg p-4">
                <p class="text-gray-400 text-sm mb-1">Revenue</p>
                <p class="text-2xl font-bold text-green-400">${{ number_format($report->total_revenue ?? 0) }}</p>
            </div>
        </div>

        @if(isset($report->data))
            <div class="space-y-6">
                <div>
                    <h2 class="text-xl font-semibold text-white mb-4">Report Data</h2>
                    <div class="bg-gray-700 rounded-lg p-6">
                        <pre class="text-gray-300 text-sm overflow-x-auto">{{ json_encode(json_decode($report->data), JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
