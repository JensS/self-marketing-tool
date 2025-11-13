@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto" x-data="{ filter: 'all' }">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white">Todos</h1>
        <p class="text-gray-400 mt-1">Your tasks and AI-generated recommendations</p>
    </div>

    <!-- Filters -->
    <div class="bg-gray-800 rounded-lg shadow-lg p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            <button @click="filter = 'all'" :class="filter === 'all' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                All
            </button>
            <button @click="filter = 'pending'" :class="filter === 'pending' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Pending
            </button>
            <button @click="filter = 'completed'" :class="filter === 'completed' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                Completed
            </button>
            <button @click="filter = 'high'" :class="filter === 'high' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                High Priority
            </button>
            <button @click="filter = 'ai'" :class="filter === 'ai' ? 'bg-blue-600' : 'bg-gray-700'" class="px-4 py-2 rounded-lg text-white text-sm transition-colors hover:bg-blue-500">
                AI Generated
            </button>
        </div>
    </div>

    @if(isset($todos) && count($todos) > 0)
        <div class="space-y-3">
            @foreach($todos as $todo)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6"
                     x-show="filter === 'all' ||
                            (filter === 'pending' && '{{ $todo->status }}' === 'pending') ||
                            (filter === 'completed' && '{{ $todo->status }}' === 'completed') ||
                            (filter === 'high' && '{{ $todo->priority }}' === 'high') ||
                            (filter === 'ai' && {{ $todo->is_ai_generated ? 'true' : 'false' }})">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-4 flex-1">
                            <form method="POST" action="{{ route('todos.update', $todo) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $todo->status === 'completed' ? 'pending' : 'completed' }}">
                                <button type="submit" class="mt-1">
                                    <div class="w-6 h-6 rounded border-2 {{ $todo->status === 'completed' ? 'bg-green-600 border-green-600' : 'border-gray-600 hover:border-gray-400' }} flex items-center justify-center transition-colors">
                                        @if($todo->status === 'completed')
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        @endif
                                    </div>
                                </button>
                            </form>

                            <div class="flex-1">
                                <h3 class="text-white font-medium {{ $todo->status === 'completed' ? 'line-through opacity-50' : '' }}">
                                    {{ $todo->title }}
                                </h3>
                                @if($todo->description)
                                    <p class="text-gray-400 text-sm mt-1">{{ $todo->description }}</p>
                                @endif
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium
                                        {{ $todo->priority === 'high' ? 'bg-red-900 text-red-200' :
                                           ($todo->priority === 'medium' ? 'bg-yellow-900 text-yellow-200' : 'bg-gray-700 text-gray-300') }}">
                                        {{ ucfirst($todo->priority) }}
                                    </span>
                                    <span class="text-gray-400 text-xs">{{ $todo->category }}</span>
                                    @if($todo->is_ai_generated)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-purple-900 text-purple-200">
                                            AI Generated
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($todo->status !== 'completed')
                            <form method="POST" action="{{ route('todos.destroy', $todo) }}" class="ml-4">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-red-400 transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Todos Yet</h3>
            <p class="text-gray-400">AI will generate recommendations based on your data</p>
        </div>
    @endif
</div>
@endsection
