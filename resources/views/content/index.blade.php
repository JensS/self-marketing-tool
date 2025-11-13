@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto" x-data="{ filter: 'all' }">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">Content</h1>
        <p class="text-gray-400 mt-1">Track your content performance across platforms</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 rounded-lg shadow-lg p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            <button @click="filter = 'all'" :class="filter === 'all' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                All Content
            </button>
            @if(isset($platforms))
                @foreach($platforms as $platform)
                    <button @click="filter = '{{ $platform->id }}'" :class="filter === '{{ $platform->id }}' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                        {{ $platform->name }}
                    </button>
                @endforeach
            @endif
        </div>
    </div>

    @if(isset($contents) && count($contents) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($contents as $content)
                <div class="bg-gray-800 rounded-lg shadow-lg hover:shadow-xl transition-shadow"
                     x-show="filter === 'all' || filter === '{{ $content->platform_id }}'">
                    <a href="{{ route('content.show', $content) }}" class="block p-6">
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold text-white mb-2">{{ $content->title }}</h3>
                            <p class="text-gray-400 text-sm">{{ Str::limit($content->description ?? '', 100) }}</p>
                        </div>

                        <div class="space-y-2 mb-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Views</span>
                                <span class="text-white font-semibold">{{ number_format($content->views ?? 0) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Engagements</span>
                                <span class="text-white font-semibold">{{ number_format($content->engagements ?? 0) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Attributed Leads</span>
                                <span class="text-white font-semibold">{{ $content->attributed_leads_count ?? 0 }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-gray-700">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-700 text-gray-200">
                                {{ $content->platform->name ?? 'Unknown' }}
                            </span>
                            <span class="text-gray-400 text-xs">{{ $content->published_at ? $content->published_at->format('M d, Y') : 'Draft' }}</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $contents->links() }}
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Content Tracked Yet</h3>
            <p class="text-gray-400">Connect platforms to start tracking your content</p>
        </div>
    @endif
</div>
@endsection
