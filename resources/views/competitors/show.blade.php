@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('competitors.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Competitors
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2">{{ $competitor->name }}</h1>
                        @if($competitor->website)
                            <a href="{{ $competitor->website }}" target="_blank" class="text-blue-400 hover:text-blue-300 flex items-center">
                                {{ $competitor->website }}
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                    <a href="{{ route('competitors.edit', $competitor) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                        Edit
                    </a>
                </div>

                @if($competitor->notes)
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold text-white mb-2">Notes</h3>
                        <div class="bg-gray-700 rounded-lg p-4 text-gray-300">
                            {{ $competitor->notes }}
                        </div>
                    </div>
                @endif

                @if($competitor->analysis)
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">AI Analysis</h3>
                        <div class="bg-gray-700 rounded-lg p-4 text-gray-300">
                            {{ $competitor->analysis }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Details</h2>
                <div class="space-y-3">
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Added</span>
                        <span class="text-white">{{ $competitor->created_at->format('M d, Y') }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Last Updated</span>
                        <span class="text-white">{{ $competitor->updated_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Actions</h2>
                <div class="space-y-2">
                    <a href="{{ route('competitors.edit', $competitor) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                        Edit Competitor
                    </a>
                    <form method="POST" action="{{ route('competitors.destroy', $competitor) }}" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="block w-full bg-red-600 hover:bg-red-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                            Delete Competitor
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
