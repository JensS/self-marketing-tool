@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white">Marketing Platforms</h1>
            <p class="text-gray-400 mt-1">Manage your marketing platform connections and data syncing</p>
        </div>
        <a href="{{ route('platforms.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
            Add Platform
        </a>
    </div>

    @if(isset($platforms) && count($platforms) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($platforms as $platform)
                <div class="bg-gray-800 rounded-lg shadow-lg p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-semibold text-white mb-1">{{ $platform->name }}</h3>
                            <p class="text-sm text-gray-400 mb-2">{{ ucfirst($platform->type) }}</p>
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium
                                    {{ $platform->is_active ? 'bg-green-900 text-green-200' : 'bg-gray-700 text-gray-300' }}">
                                    {{ $platform->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($platform->last_sync_status)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium
                                        {{ $platform->last_sync_status === 'success' ? 'bg-blue-900 text-blue-200' : ($platform->last_sync_status === 'failed' ? 'bg-red-900 text-red-200' : 'bg-yellow-900 text-yellow-200') }}">
                                        {{ ucfirst($platform->last_sync_status) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-gray-700 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                            </svg>
                        </div>
                    </div>

                    <div class="space-y-2 mb-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-400">Content Items</span>
                            <span class="text-white font-semibold">{{ $platform->content_items_count ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-400">Attributed Leads</span>
                            <span class="text-white font-semibold">{{ $platform->leads_count ?? 0 }}</span>
                        </div>
                        @if($platform->last_synced_at)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-400">Last Synced</span>
                                <span class="text-white text-xs">{{ $platform->last_synced_at->diffForHumans() }}</span>
                            </div>
                        @endif
                    </div>

                    @if($platform->last_sync_status === 'failed' && $platform->sync_error_message)
                        <div class="mb-4 p-3 bg-red-900/30 border border-red-800 rounded-lg">
                            <div class="flex items-start">
                                <svg class="w-5 h-5 text-red-400 mt-0.5 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <div class="flex-1">
                                    <p class="text-xs font-semibold text-red-300 mb-1">Sync Failed</p>
                                    <p class="text-xs text-red-200">{{ $platform->sync_error_message }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2">
                        @if($platform->is_active)
                            @if($platform->type === 'instagram' && $platform->sync_method === 'csv')
                                <button onclick="openCsvUploadModal({{ $platform->id }})" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                                    Upload CSV
                                </button>
                            @else
                                <button onclick="syncPlatform({{ $platform->id }})" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                                    Sync Now
                                </button>
                            @endif
                        @endif
                        <form method="POST" action="{{ route('platforms.destroy', $platform) }}" onsubmit="return confirm('Are you sure you want to remove this platform? All associated data will be kept.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded-lg text-sm transition-colors">
                                Remove Platform
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-gray-800 rounded-lg shadow-lg p-12 text-center">
            <svg class="w-16 h-16 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No Platforms Yet</h3>
            <p class="text-gray-400 mb-6">Add your marketing platforms to start tracking performance and generating leads</p>
            <a href="{{ route('platforms.create') }}" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                Add Your First Platform
            </a>
        </div>
    @endif

    <!-- CSV Upload Modal -->
    <div id="csvUploadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50" onclick="closeCsvUploadModal(event)">
        <div class="bg-gray-800 rounded-lg shadow-xl max-w-2xl w-full mx-4 p-6" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-white">Upload Instagram CSV Files</h2>
                <button onclick="closeCsvUploadModal()" class="text-gray-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div id="dropZone" class="border-2 border-dashed border-gray-600 rounded-lg p-8 text-center transition-colors hover:border-green-500 cursor-pointer">
                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                <p class="text-white text-lg font-semibold mb-2">Drag & drop CSV files here</p>
                <p class="text-gray-400 text-sm mb-4">or click to browse files</p>
                <p class="text-gray-500 text-xs">Upload multiple CSV files at once (Views, Reach, Interactions, etc.)</p>
                <input type="file" id="csvFileInput" multiple accept=".csv" class="hidden" onchange="handleFileSelect(event)">
            </div>

            <div id="fileList" class="mt-4 space-y-2 hidden"></div>

            <div class="flex justify-end space-x-3 mt-6">
                <button onclick="closeCsvUploadModal()" class="px-4 py-2 text-gray-300 hover:text-white transition-colors">
                    Cancel
                </button>
                <button id="uploadButton" onclick="uploadFiles()" disabled class="px-6 py-2 bg-green-600 hover:bg-green-700 disabled:bg-gray-700 disabled:cursor-not-allowed text-white rounded-lg transition-colors">
                    Upload Files
                </button>
            </div>
        </div>
    </div>

    <script>
    let currentPlatformId = null;
    let selectedFiles = [];

    function openCsvUploadModal(platformId) {
        currentPlatformId = platformId;
        selectedFiles = [];
        document.getElementById('csvUploadModal').classList.remove('hidden');
        document.getElementById('csvUploadModal').classList.add('flex');
        document.getElementById('fileList').classList.add('hidden');
        document.getElementById('uploadButton').disabled = true;
    }

    function closeCsvUploadModal(event) {
        if (!event || event.target.id === 'csvUploadModal') {
            document.getElementById('csvUploadModal').classList.add('hidden');
            document.getElementById('csvUploadModal').classList.remove('flex');
            document.getElementById('csvFileInput').value = '';
            selectedFiles = [];
        }
    }

    // Drag & Drop handlers
    const dropZone = document.getElementById('dropZone');

    dropZone.addEventListener('click', () => {
        document.getElementById('csvFileInput').click();
    });

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-green-500', 'bg-green-900', 'bg-opacity-10');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-green-500', 'bg-green-900', 'bg-opacity-10');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-green-500', 'bg-green-900', 'bg-opacity-10');

        const files = Array.from(e.dataTransfer.files).filter(f => f.name.endsWith('.csv'));
        if (files.length > 0) {
            selectedFiles = files;
            displayFileList();
        }
    });

    function handleFileSelect(event) {
        const files = Array.from(event.target.files).filter(f => f.name.endsWith('.csv'));
        if (files.length > 0) {
            selectedFiles = files;
            displayFileList();
        }
    }

    function displayFileList() {
        const fileList = document.getElementById('fileList');
        const uploadButton = document.getElementById('uploadButton');

        if (selectedFiles.length === 0) {
            fileList.classList.add('hidden');
            uploadButton.disabled = true;
            return;
        }

        fileList.classList.remove('hidden');
        uploadButton.disabled = false;

        fileList.innerHTML = selectedFiles.map((file, index) => `
            <div class="flex items-center justify-between p-3 bg-gray-700 rounded-lg">
                <div class="flex items-center space-x-3">
                    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <div>
                        <p class="text-white text-sm font-medium">${file.name}</p>
                        <p class="text-gray-400 text-xs">${(file.size / 1024).toFixed(1)} KB</p>
                    </div>
                </div>
                <button onclick="removeFile(${index})" class="text-red-400 hover:text-red-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        `).join('');
    }

    function removeFile(index) {
        selectedFiles.splice(index, 1);
        displayFileList();
    }

    async function uploadFiles() {
        if (selectedFiles.length === 0) return;

        const uploadButton = document.getElementById('uploadButton');
        uploadButton.disabled = true;
        uploadButton.textContent = 'Uploading...';

        let successCount = 0;
        let totalMetrics = 0;
        const errors = [];

        for (const file of selectedFiles) {
            const formData = new FormData();
            formData.append('csv_file', file);

            try {
                const response = await fetch(`/platforms/${currentPlatformId}/upload-csv`, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    successCount++;
                    totalMetrics += data.result.metrics_created || 0;
                } else {
                    errors.push(`${file.name}: ${data.message || 'Unknown error'}`);
                }
            } catch (error) {
                errors.push(`${file.name}: ${error.message}`);
            }
        }

        // Show result
        if (errors.length === 0) {
            alert(`✓ Successfully imported ${successCount} file(s)!\n${totalMetrics} metrics imported.`);
            closeCsvUploadModal();
            location.reload();
        } else {
            alert(`Imported ${successCount} of ${selectedFiles.length} files.\n\nErrors:\n${errors.join('\n')}`);
        }

        uploadButton.disabled = false;
        uploadButton.textContent = 'Upload Files';
    }

    function syncPlatform(platformId) {
        if (confirm('Start syncing data from this platform now?')) {
            // Disable button and show loading state
            const button = event.target;
            button.disabled = true;
            button.textContent = 'Syncing...';

            fetch(`/platforms/${platformId}/sync`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => {
                return response.json().then(data => ({
                    ok: response.ok,
                    status: response.status,
                    data: data
                }));
            })
            .then(({ ok, status, data }) => {
                if (ok) {
                    alert(data.message || 'Sync started successfully!');
                } else {
                    alert('Sync failed: ' + (data.message || data.error || 'Unknown error'));
                }
                location.reload();
            })
            .catch(error => {
                alert('Failed to start sync. Please try again.\n\nError: ' + error.message);
                console.error('Error:', error);
                button.disabled = false;
                button.textContent = 'Sync Now';
            });
        }
    }
    </script>
</div>
@endsection
