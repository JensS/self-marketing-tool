@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Portfolio</h1>
            <p class="text-gray-400 mt-1">Track your work and its marketing performance</p>
        </div>
        <a href="{{ route('portfolio.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
            Add Portfolio Item
        </a>
    </div>

    @if(isset($portfolioItems) && count($portfolioItems) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($portfolioItems as $item)
                <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                    @if($item->image_url)
                        <div class="h-48 bg-gray-700 overflow-hidden">
                            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="h-48 bg-gray-700 flex items-center justify-center">
                            <svg class="w-16 h-16 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    @endif

                    <div class="p-6">
                        <h3 class="text-xl font-semibold text-white mb-2">{{ $item->title }}</h3>
                        <p class="text-gray-400 text-sm mb-4">{{ Str::limit($item->description, 100) }}</p>

                        <div class="space-y-2 mb-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">ROI</span>
                                <span class="text-green-400 font-semibold">{{ number_format($item->roi ?? 0, 1) }}%</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Attributed Leads</span>
                                <span class="text-white font-semibold">{{ $item->attributed_leads_count ?? 0 }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Projects Won</span>
                                <span class="text-white font-semibold">{{ $item->projects_won_count ?? 0 }}</span>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2">
                            <a href="{{ route('portfolio.show', $item) }}" class="flex-1 bg-gray-700 hover:bg-gray-600 text-white text-center py-2 px-4 rounded-lg text-sm transition-colors">
                                View Details
                            </a>
                            <a href="{{ route('portfolio.edit', $item) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $portfolioItems->links() }}
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Portfolio Items Yet</h3>
            <p class="text-gray-400 mb-6">Start showcasing your work to track its marketing performance</p>
            <a href="{{ route('portfolio.create') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                Add Your First Portfolio Item
            </a>
        </div>
    @endif
</div>
@endsection
