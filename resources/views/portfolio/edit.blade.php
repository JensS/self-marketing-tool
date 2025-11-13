@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('portfolio.show', $portfolioItem) }}" class="text-blue-400 hover:text-blue-300 text-sm flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Portfolio Item
        </a>
    </div>

    <div class="bg-gray-800 rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-white mb-2">Edit Portfolio Item</h1>
        <p class="text-gray-400 mb-8">Update your portfolio item details</p>

        <form method="POST" action="{{ route('portfolio.update', $portfolioItem) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="space-y-6">
                <!-- Title -->
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-300 mb-2">
                        Title <span class="text-red-400">*</span>
                    </label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        value="{{ old('title', $portfolioItem->title) }}"
                        required
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Enter portfolio item title"
                    >
                    @error('title')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-300 mb-2">
                        Description
                    </label>
                    <textarea
                        name="description"
                        id="description"
                        rows="4"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Describe this portfolio item"
                    >{{ old('description', $portfolioItem->description) }}</textarea>
                    @error('description')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Category -->
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-300 mb-2">
                        Category
                    </label>
                    <select
                        name="category"
                        id="category"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    >
                        <option value="">Select a category</option>
                        <option value="Web Design" {{ old('category', $portfolioItem->category) === 'Web Design' ? 'selected' : '' }}>Web Design</option>
                        <option value="Branding" {{ old('category', $portfolioItem->category) === 'Branding' ? 'selected' : '' }}>Branding</option>
                        <option value="Photography" {{ old('category', $portfolioItem->category) === 'Photography' ? 'selected' : '' }}>Photography</option>
                        <option value="Development" {{ old('category', $portfolioItem->category) === 'Development' ? 'selected' : '' }}>Development</option>
                        <option value="Marketing" {{ old('category', $portfolioItem->category) === 'Marketing' ? 'selected' : '' }}>Marketing</option>
                        <option value="Other" {{ old('category', $portfolioItem->category) === 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('category')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- URL -->
                <div>
                    <label for="url" class="block text-sm font-medium text-gray-300 mb-2">
                        Project URL
                    </label>
                    <input
                        type="url"
                        name="url"
                        id="url"
                        value="{{ old('url', $portfolioItem->url) }}"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="https://example.com"
                    >
                    @error('url')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Current Image -->
                @if($portfolioItem->image_url)
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Current Image</label>
                        <div class="relative inline-block">
                            <img src="{{ $portfolioItem->image_url }}" alt="{{ $portfolioItem->title }}" class="h-40 rounded-lg">
                        </div>
                    </div>
                @endif

                <!-- Image Upload -->
                <div>
                    <label for="image" class="block text-sm font-medium text-gray-300 mb-2">
                        {{ $portfolioItem->image_url ? 'Replace Image' : 'Featured Image' }}
                    </label>
                    <input
                        type="file"
                        name="image"
                        id="image"
                        accept="image/*"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-gray-600 file:text-white hover:file:bg-gray-500"
                    >
                    <p class="mt-1 text-sm text-gray-400">PNG, JPG, GIF up to 10MB</p>
                    @error('image')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tags -->
                <div>
                    <label for="tags" class="block text-sm font-medium text-gray-300 mb-2">
                        Tags
                    </label>
                    <input
                        type="text"
                        name="tags"
                        id="tags"
                        value="{{ old('tags', $portfolioItem->tags) }}"
                        class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="design, web, modern (comma separated)"
                    >
                    <p class="mt-1 text-sm text-gray-400">Separate tags with commas</p>
                    @error('tags')
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-700">
                <a href="{{ route('portfolio.show', $portfolioItem) }}" class="px-6 py-2 text-gray-300 hover:text-white transition-colors">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-gray-800"
                >
                    Update Portfolio Item
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
