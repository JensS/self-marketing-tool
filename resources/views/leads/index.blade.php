@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Leads</h1>
            <p class="text-gray-400 mt-1">Manage your lead pipeline with full attribution tracking</p>
        </div>
        <a href="{{ route('leads.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
            Add Lead
        </a>
    </div>

    <!-- Kanban Board -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4" x-data="{ dragging: null }">
        @php
            $columns = [
                'inquiry' => ['title' => 'Inquiry', 'color' => 'blue'],
                'qualified' => ['title' => 'Qualified', 'color' => 'purple'],
                'proposal_sent' => ['title' => 'Proposal Sent', 'color' => 'yellow'],
                'negotiation' => ['title' => 'Negotiation', 'color' => 'orange'],
                'won' => ['title' => 'Won', 'color' => 'green'],
                'lost' => ['title' => 'Lost', 'color' => 'red']
            ];
        @endphp

        @foreach($columns as $status => $config)
            <div class="bg-gray-800 rounded-lg p-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-white">{{ $config['title'] }}</h3>
                    <span class="bg-gray-700 text-gray-300 text-xs font-semibold px-2 py-1 rounded">
                        {{ isset($leadsByStatus[$status]) ? count($leadsByStatus[$status]) : 0 }}
                    </span>
                </div>

                <div class="space-y-3 min-h-[200px]">
                    @if(isset($leadsByStatus[$status]))
                        @foreach($leadsByStatus[$status] as $lead)
                            <div class="bg-gray-700 rounded-lg p-4 hover:bg-gray-600 transition-colors cursor-pointer" onclick="window.location='{{ route('leads.show', $lead) }}'">
                                <h4 class="text-white font-medium mb-1">{{ $lead->name }}</h4>
                                <p class="text-gray-400 text-sm mb-2">{{ $lead->email }}</p>

                                @if($lead->estimated_value)
                                    <p class="text-green-400 font-semibold text-sm mb-2">${{ number_format($lead->estimated_value) }}</p>
                                @endif

                                @if($lead->portfolio_item_id)
                                    <div class="flex items-center text-xs text-gray-400">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                        </svg>
                                        Portfolio Attribution
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- Stats Summary -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
        <div class="bg-gray-800 rounded-lg shadow-lg p-6">
            <p class="text-gray-400 text-sm">Total Leads</p>
            <p class="text-3xl font-bold text-white mt-2">{{ $totalLeads ?? 0 }}</p>
        </div>
        <div class="bg-gray-800 rounded-lg shadow-lg p-6">
            <p class="text-gray-400 text-sm">Conversion Rate</p>
            <p class="text-3xl font-bold text-green-400 mt-2">{{ number_format($conversionRate ?? 0, 1) }}%</p>
        </div>
        <div class="bg-gray-800 rounded-lg shadow-lg p-6">
            <p class="text-gray-400 text-sm">Pipeline Value</p>
            <p class="text-3xl font-bold text-white mt-2">${{ number_format($pipelineValue ?? 0) }}</p>
        </div>
        <div class="bg-gray-800 rounded-lg shadow-lg p-6">
            <p class="text-gray-400 text-sm">Won Value</p>
            <p class="text-3xl font-bold text-green-400 mt-2">${{ number_format($wonValue ?? 0) }}</p>
        </div>
    </div>
</div>
@endsection
