@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('leads.index') }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Leads
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-white mb-2">{{ $lead->name }}</h1>
                        <p class="text-gray-400">{{ $lead->email }}</p>
                        @if($lead->phone)
                            <p class="text-gray-400">{{ $lead->phone }}</p>
                        @endif
                    </div>
                    <a href="{{ route('leads.edit', $lead) }}" class="bg-gray-700 hover:bg-gray-600 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                        Edit
                    </a>
                </div>

                <!-- Lead Status -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-300 mb-2">Status</label>
                    <select
                        onchange="this.form.submit()"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="inquiry" {{ $lead->status === 'inquiry' ? 'selected' : '' }}>Inquiry</option>
                        <option value="qualified" {{ $lead->status === 'qualified' ? 'selected' : '' }}>Qualified</option>
                        <option value="proposal_sent" {{ $lead->status === 'proposal_sent' ? 'selected' : '' }}>Proposal Sent</option>
                        <option value="negotiation" {{ $lead->status === 'negotiation' ? 'selected' : '' }}>Negotiation</option>
                        <option value="won" {{ $lead->status === 'won' ? 'selected' : '' }}>Won</option>
                        <option value="lost" {{ $lead->status === 'lost' ? 'selected' : '' }}>Lost</option>
                    </select>
                </div>

                @if($lead->notes)
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-300 mb-2">Notes</label>
                        <div class="bg-gray-700 rounded-lg p-4 text-gray-300">
                            {{ $lead->notes }}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Attribution Chain -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Attribution Chain</h2>
                <p class="text-gray-400 text-sm mb-4">How this lead discovered you</p>

                <div class="space-y-4">
                    @if($lead->platform)
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-white font-medium">Platform</h3>
                                <p class="text-gray-400 text-sm">{{ $lead->platform->name }}</p>
                            </div>
                        </div>
                    @endif

                    @if($lead->content)
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-10 h-10 bg-purple-600 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-white font-medium">Content</h3>
                                <p class="text-gray-400 text-sm">{{ $lead->content->title }}</p>
                            </div>
                        </div>
                    @endif

                    @if($lead->portfolioItem)
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0 w-10 h-10 bg-green-600 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-white font-medium">Portfolio Item</h3>
                                <p class="text-gray-400 text-sm">{{ $lead->portfolioItem->title }}</p>
                            </div>
                        </div>
                    @endif

                    @if(!$lead->platform_id && !$lead->content_id && !$lead->portfolio_item_id)
                        <p class="text-gray-400 text-center py-8">No attribution data available</p>
                    @endif
                </div>
            </div>

            <!-- Related Projects -->
            @if(isset($relatedProjects) && count($relatedProjects) > 0)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                    <h2 class="text-xl font-semibold text-white mb-4">Related Projects</h2>
                    <div class="space-y-3">
                        @foreach($relatedProjects as $project)
                            <div class="bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-white font-medium">{{ $project->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $project->status }}</p>
                                    </div>
                                    <p class="text-green-400 font-semibold">${{ number_format($project->value) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Lead Details -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Details</h2>
                <div class="space-y-4">
                    @if($lead->estimated_value)
                        <div>
                            <span class="text-gray-400 text-sm block mb-1">Estimated Value</span>
                            <span class="text-2xl font-bold text-green-400">${{ number_format($lead->estimated_value) }}</span>
                        </div>
                    @endif

                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Status</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                            {{ $lead->status === 'won' ? 'bg-green-900 text-green-200' :
                               ($lead->status === 'lost' ? 'bg-red-900 text-red-200' : 'bg-blue-900 text-blue-200') }}">
                            {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                        </span>
                    </div>

                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Created</span>
                        <span class="text-white">{{ $lead->created_at->format('M d, Y') }}</span>
                    </div>

                    <div>
                        <span class="text-gray-400 text-sm block mb-1">Last Updated</span>
                        <span class="text-white">{{ $lead->updated_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold text-white mb-4">Actions</h2>
                <div class="space-y-2">
                    <a href="{{ route('leads.edit', $lead) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                        Edit Lead
                    </a>
                    @if($lead->status !== 'won')
                        <form method="POST" action="{{ route('leads.update', $lead) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="won">
                            <button type="submit" class="block w-full bg-green-600 hover:bg-green-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                                Mark as Won
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('leads.destroy', $lead) }}" onsubmit="return confirm('Are you sure you want to delete this lead?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="block w-full bg-red-600 hover:bg-red-700 text-white text-center py-2 px-4 rounded-lg transition-colors">
                            Delete Lead
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
