@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('insights.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Insights
        </a>
    </div>

    <div class="bg-gray-800 rounded-lg shadow-lg p-8">
        <div class="flex items-start mb-6">
            <svg class="w-12 h-12 text-yellow-400 mr-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
            <div class="flex-1">
                <h1 class="text-3xl font-bold text-white mb-2">{{ $insight->title }}</h1>
                <div class="flex items-center gap-3 text-sm">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-gray-700 text-gray-200">
                        {{ $insight->category }}
                    </span>
                    <span class="text-gray-400">{{ $insight->created_at->format('M d, Y') }}</span>
                    @if($insight->confidence_score)
                        <span class="text-gray-400">{{ $insight->confidence_score }}% confidence</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="prose prose-invert max-w-none mb-8">
            <h2 class="text-xl font-semibold text-white mb-3">Summary</h2>
            <p class="text-gray-300 mb-6">{{ $insight->summary }}</p>

            @if($insight->recommendations)
                <h2 class="text-xl font-semibold text-white mb-3">Recommendations</h2>
                <div class="bg-gray-700 rounded-lg p-6 text-gray-300">
                    {!! nl2br(e($insight->recommendations)) !!}
                </div>
            @endif
        </div>

        @if($insight->data)
            <div class="bg-gray-700 rounded-lg p-6 mb-6">
                <h3 class="text-lg font-semibold text-white mb-3">Supporting Data</h3>
                <pre class="text-gray-300 text-sm overflow-x-auto">{{ json_encode(json_decode($insight->data), JSON_PRETTY_PRINT) }}</pre>
            </div>
        @endif

        <div class="flex items-center justify-between pt-6 border-t border-gray-700">
            <span class="text-gray-400 text-sm">Generated {{ $insight->created_at->diffForHumans() }}</span>
            <form method="POST" action="{{ route('insights.update', $insight) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_read" value="1">
                @if(!$insight->is_read)
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                        Mark as Read
                    </button>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
