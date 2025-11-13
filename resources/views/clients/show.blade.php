@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('clients.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Clients
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2">{{ $client->name }}</h1>
                        <p class="text-gray-400">{{ $client->email }}</p>
                        @if($client->phone)
                            <p class="text-gray-400">{{ $client->phone }}</p>
                        @endif
                    </div>
                    <a href="{{ route('clients.edit', $client) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                        Edit
                    </a>
                </div>

                @if($client->notes)
                    <div>
                        <h3 class="text-lg font-semibold text-white mb-2">Notes</h3>
                        <p class="text-gray-300">{{ $client->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Project History</h2>
                @if(isset($projects) && count($projects) > 0)
                    <div class="space-y-3">
                        @foreach($projects as $project)
                            <div class="bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-medium">{{ $project->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $project->created_at->format('M d, Y') }}</p>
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
                    <p class="text-gray-400 text-center py-8">No projects yet</p>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Lifetime Value</h2>
                <p class="text-4xl font-bold text-green-400 mb-4">${{ number_format($client->lifetime_value ?? 0) }}</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Total Projects</span>
                        <span class="text-white font-semibold">{{ $client->projects_count ?? 0 }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Client Since</span>
                        <span class="text-white">{{ $client->created_at->format('M Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Actions</h2>
                <div class="space-y-2">
                    <a href="{{ route('clients.edit', $client) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                        Edit Client
                    </a>
                    <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="block w-full bg-red-600 hover:bg-red-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                            Delete Client
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
