@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('projects.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Projects
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2">{{ $project->name }}</h1>
                        <p class="text-gray-400">{{ $project->client->name ?? 'No client assigned' }}</p>
                    </div>
                    <a href="{{ route('projects.edit', $project) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                        Edit
                    </a>
                </div>

                @if($project->description)
                    <div class="mb-6">
                        <h3 class="text-lg font-semibold text-white mb-2">Description</h3>
                        <p class="text-gray-300">{{ $project->description }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Start Date</span>
                        <span class="text-white">{{ $project->start_date ? $project->start_date->format('M d, Y') : 'Not set' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">End Date</span>
                        <span class="text-white">{{ $project->end_date ? $project->end_date->format('M d, Y') : 'Not set' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Details</h2>
                <div class="space-y-4">
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Value</span>
                        <span class="text-2xl font-bold text-green-400">${{ number_format($project->value) }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Status</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                            {{ $project->status === 'completed' ? 'bg-green-900 text-green-200' :
                               ($project->status === 'active' ? 'bg-blue-900 text-blue-200' : 'bg-gray-600 text-gray-200') }}">
                            {{ ucfirst($project->status) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Actions</h2>
                <div class="space-y-2">
                    <a href="{{ route('projects.edit', $project) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                        Edit Project
                    </a>
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Are you sure?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="block w-full bg-red-600 hover:bg-red-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                            Delete Project
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
