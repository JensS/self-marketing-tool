@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('portfolio.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Portfolio
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                @if($portfolioItem->image_url)
                    <div class="h-96 bg-gray-700 overflow-hidden">
                        <img src="{{ $portfolioItem->image_url }}" alt="{{ $portfolioItem->title }}" class="w-full h-full object-cover">
                    </div>
                @endif

                <div class="p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h1 class="text-3xl font-bold text-white mb-2">{{ $portfolioItem->title }}</h1>
                            <p class="text-gray-400">Created {{ $portfolioItem->created_at->format('M d, Y') }}</p>
                        </div>
                        <a href="{{ route('portfolio.edit', $portfolioItem) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                            Edit
                        </a>
                    </div>

                    <div class="prose prose-invert max-w-none">
                        <p class="text-gray-300">{{ $portfolioItem->description }}</p>
                    </div>

                    @if($portfolioItem->url)
                        <div class="mt-6">
                            <a href="{{ $portfolioItem->url }}" target="_blank" class="inline-flex items-center text-blue-400 hover:text-blue-300">
                                View Live Project
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Attributed Leads -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Attributed Leads</h2>
                @if(isset($attributedLeads) && count($attributedLeads) > 0)
                    <div class="space-y-3">
                        @foreach($attributedLeads as $lead)
                            <div class="bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-medium">{{ $lead->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $lead->email }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium {{ $lead->status === 'won' ? 'bg-green-900 text-green-200' : 'bg-blue-900 text-blue-200' }}">
                                            {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                                        </span>
                                        @if($lead->estimated_value)
                                            <p class="text-gray-300 text-sm mt-1">${{ number_format($lead->estimated_value) }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-400 text-center py-8">No leads attributed to this portfolio item yet</p>
                @endif
            </div>

            <!-- Related Projects -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Related Projects</h2>
                @if(isset($relatedProjects) && count($relatedProjects) > 0)
                    <div class="space-y-3">
                        @foreach($relatedProjects as $project)
                            <div class="bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-medium">{{ $project->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $project->client->name ?? 'Unknown Client' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-green-400 font-semibold">${{ number_format($project->value) }}</p>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-600 text-gray-200 mt-1">
                                            {{ ucfirst($project->status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-400 text-center py-8">No projects linked to this portfolio item yet</p>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Performance Metrics -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Performance</h2>
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-gray-400 text-sm">ROI</span>
                            <span class="text-2xl font-bold text-green-400">{{ number_format($portfolioItem->roi ?? 0, 1) }}%</span>
                        </div>
                        <div class="w-full bg-gray-700 rounded-full h-2">
                            <div class="bg-green-500 h-2 rounded-full" style="width: {{ min($portfolioItem->roi ?? 0, 100) }}%"></div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-700">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-gray-400 text-sm">Total Leads</span>
                            <span class="text-xl font-bold text-white">{{ $portfolioItem->attributed_leads_count ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-gray-400 text-sm">Won Projects</span>
                            <span class="text-xl font-bold text-white">{{ $portfolioItem->projects_won_count ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400 text-sm">Total Value</span>
                            <span class="text-xl font-bold text-green-400">${{ number_format($portfolioItem->total_value ?? 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Details</h2>
                <div class="space-y-3">
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Category</span>
                        <span class="text-white">{{ $portfolioItem->category ?? 'Uncategorized' }}</span>
                    </div>
                    @if($portfolioItem->tags)
                        <div>
                            <span class="text-gray-400 text-sm block mb-2">Tags</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach(explode(',', $portfolioItem->tags) as $tag)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-700 text-gray-200">
                                        {{ trim($tag) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Added</span>
                        <span class="text-white">{{ $portfolioItem->created_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Actions</h2>
                <div class="space-y-2">
                    <a href="{{ route('portfolio.edit', $portfolioItem) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                        Edit Portfolio Item
                    </a>
                    <form method="POST" action="{{ route('portfolio.destroy', $portfolioItem) }}" onsubmit="return confirm('Are you sure you want to delete this portfolio item?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="block w-full bg-red-600 hover:bg-red-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                            Delete Portfolio Item
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
