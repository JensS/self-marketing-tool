@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto" x-data="{ filter: 'all' }">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">AI Insights</h1>
        <p class="text-gray-400 mt-1">Data-driven recommendations for your business</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 rounded-lg shadow-lg p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            <button @click="filter = 'all'" :class="filter === 'all' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                All
            </button>
            <button @click="filter = 'unread'" :class="filter === 'unread' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Unread
            </button>
            <button @click="filter = 'marketing'" :class="filter === 'marketing' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Marketing
            </button>
            <button @click="filter = 'portfolio'" :class="filter === 'portfolio' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Portfolio
            </button>
            <button @click="filter = 'leads'" :class="filter === 'leads' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Leads
            </button>
        </div>
    </div>

    @if(isset($insights) && count($insights) > 0)
        <div class="space-y-4">
            @foreach($insights as $insight)
                <div class="bg-gray-800 rounded-lg shadow-lg hover:shadow-xl transition-shadow"
                     x-show="filter === 'all' ||
                            (filter === 'unread' && !{{ $insight->is_read ? 'true' : 'false' }}) ||
                            (filter === '{{ strtolower($insight->category) }}')">
                    <a href="{{ route('insights.show', $insight) }}" class="block p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <h3 class="text-xl font-semibold text-white">{{ $insight->title }}</h3>
                                    @if(!$insight->is_read)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-blue-900 text-blue-200">
                                            New
                                        </span>
                                    @endif
                                </div>
                                <p class="text-gray-300 mb-3">{{ $insight->summary }}</p>
                                <div class="flex items-center gap-3 text-sm">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-700 text-gray-200">
                                        {{ $insight->category }}
                                    </span>
                                    <span class="text-gray-400">{{ $insight->created_at->diffForHumans() }}</span>
                                    @if($insight->confidence_score)
                                        <span class="text-gray-400">{{ $insight->confidence_score }}% confidence</span>
                                    @endif
                                </div>
                            </div>
                            <svg class="w-6 h-6 text-yellow-400 flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $insights->links() }}
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Insights Yet</h3>
            <p class="text-gray-400">AI will analyze your data and generate insights</p>
        </div>
    @endif
</div>
@endsection
