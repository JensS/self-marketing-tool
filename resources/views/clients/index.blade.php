@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Clients</h1>
            <p class="text-gray-400 mt-1">Track client lifetime value and relationships</p>
        </div>
        <a href="{{ route('clients.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
            Add Client
        </a>
    </div>

    @if(isset($clients) && count($clients) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($clients as $client)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-semibold text-white mb-1">{{ $client->name }}</h3>
                            <p class="text-gray-400 text-sm">{{ $client->email }}</p>
                        </div>
                    </div>

                    <div class="space-y-3 mb-4">
                        <div>
                            <span class="text-gray-400 text-sm block mb-1">Lifetime Value</span>
                            <span class="text-2xl font-bold text-green-400">${{ number_format($client->lifetime_value ?? 0) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-400">Total Projects</span>
                            <span class="text-white font-semibold">{{ $client->projects_count ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-400">Since</span>
                            <span class="text-white">{{ $client->created_at->format('M Y') }}</span>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2">
                        <a href="{{ route('clients.show', $client) }}" class="flex-1 bg-gray-700 hover:bg-gray-600 text-white text-center py-2 px-4 rounded-lg text-sm transition-colors">
                            View Details
                        </a>
                        <a href="{{ route('clients.edit', $client) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $clients->links() }}
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Clients Yet</h3>
            <p class="text-gray-400 mb-6">Start tracking your client relationships</p>
            <a href="{{ route('clients.create') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                Add Your First Client
            </a>
        </div>
    @endif
</div>
@endsection
