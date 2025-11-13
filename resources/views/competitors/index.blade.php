@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Competitors</h1>
            <p class="text-gray-400 mt-1">Track and analyze your competition</p>
        </div>
        <a href="{{ route('competitors.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
            Add Competitor
        </a>
    </div>

    @if(isset($competitors) && count($competitors) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($competitors as $competitor)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
                    <a href="{{ route('competitors.show', $competitor) }}">
                        <h3 class="text-xl font-semibold text-white mb-2">{{ $competitor->name }}</h3>
                        @if($competitor->website)
                            <p class="text-blue-400 text-sm mb-4 hover:underline">{{ $competitor->website }}</p>
                        @endif
                        @if($competitor->notes)
                            <p class="text-gray-400 text-sm mb-4">{{ Str::limit($competitor->notes, 100) }}</p>
                        @endif

                        <div class="flex items-center justify-between pt-4 border-t border-gray-700">
                            <span class="text-gray-400 text-xs">Added {{ $competitor->created_at->format('M d, Y') }}</span>
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $competitors->links() }}
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Competitors Tracked</h3>
            <p class="text-gray-400 mb-6">Start tracking your competition to gain insights</p>
            <a href="{{ route('competitors.create') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                Add Your First Competitor
            </a>
        </div>
    @endif
</div>
@endsection
