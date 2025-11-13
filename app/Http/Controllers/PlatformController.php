<?php

namespace App\Http\Controllers;

use App\Models\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    /**
     * Display all connected platforms.
     *
     * Shows platforms with their sync status, last sync time,
     * and connection health.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();

        $platforms = Platform::where('user_id', $user->id)
            ->withCount(['contentItems', 'leads'])
            ->orderBy('is_active', 'desc')
            ->orderBy('name')
            ->get();

        // Calculate summary statistics
        $totalPlatforms = $platforms->count();
        $activePlatforms = $platforms->where('is_active', true)->count();
        $platformsWithErrors = $platforms->where('last_sync_status', 'error')->count();

        return view('platforms.index', compact(
            'platforms',
            'totalPlatforms',
            'activePlatforms',
            'platformsWithErrors'
        ));
    }

    /**
     * Show the form to connect a new platform.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('platforms.create');
    }

    /**
     * Store platform credentials (encrypted).
     *
     * All credentials are stored in the database and encrypted.
     * This is the single source of truth for platform connections.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in([
                'instagram', 'youtube', 'linkedin', 'tiktok', 'website',
                'google_analytics', 'matomo', 'newsletter', 'crm', 'other'
            ])],
            'name' => 'required|string|max:255',
            'sync_method' => ['nullable', 'string', Rule::in(['api', 'csv', 'scraping'])],

            // Credentials (these will be encrypted and stored in database)
            'credentials' => 'nullable|array',
            'credentials.api_key' => 'nullable|string',
            'credentials.api_secret' => 'nullable|string',
            'credentials.access_token' => 'nullable|string',
            'credentials.refresh_token' => 'nullable|string',
            'credentials.username' => 'nullable|string',
            'credentials.password' => 'nullable|string',
            'credentials.channel_id' => 'nullable|string',
            'credentials.website_url' => 'nullable|url',
            'credentials.property_id' => 'nullable|string',
            'credentials.matomo_url' => 'nullable|url',
            'credentials.site_id' => 'nullable|string',
            'credentials.auth_token' => 'nullable|string',
        ]);

        // Clean up empty credentials
        if (isset($validated['credentials'])) {
            $validated['credentials'] = array_filter($validated['credentials']);
            if (empty($validated['credentials'])) {
                $validated['credentials'] = null;
            }
        }

        $validated['user_id'] = Auth::id();
        $validated['is_active'] = true; // Auto-activate when connecting
        $validated['last_sync_status'] = 'pending';

        $platform = Platform::create($validated);

        return redirect()
            ->route('platforms.index')
            ->with('success', "Platform '{$platform->name}' connected successfully!");
    }

    /**
     * Disconnect a platform.
     *
     * This will delete the platform and all associated data.
     * WARNING: This action cannot be undone!
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $platform = Platform::where('user_id', Auth::id())
            ->findOrFail($id);

        $platformName = $platform->name;
        $platform->delete();

        return redirect()
            ->route('platforms.index')
            ->with('success', "Platform '{$platformName}' disconnected successfully!");
    }

    /**
     * Manually trigger a sync for a specific platform.
     *
     * This will queue a job to sync data from the platform.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function sync($id)
    {
        $platform = Platform::where('user_id', Auth::id())
            ->findOrFail($id);

        if (!$platform->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot sync inactive platform. Please activate it first.',
            ], 400);
        }

        try {
            // Update sync status to indicate sync in progress
            $platform->update([
                'last_sync_status' => 'syncing',
                'sync_error_message' => null,
            ]);

            // Dispatch appropriate sync job based on platform type
            $jobDispatched = match ($platform->type) {
                'youtube' => $this->syncYouTube($platform),
                'instagram' => $this->syncInstagram($platform),
                'linkedin' => $this->syncLinkedIn($platform),
                'tiktok' => $this->syncTikTok($platform),
                'matomo' => $this->syncMatomo($platform),
                'google_analytics' => $this->syncGoogleAnalytics($platform),
                default => $this->syncGeneric($platform),
            };

            if (!$jobDispatched) {
                throw new \Exception("Sync not implemented for platform type: {$platform->type}");
            }

            return response()->json([
                'success' => true,
                'message' => "Sync started for '{$platform->name}'. Refresh the page in a moment to see results.",
            ]);
        } catch (\Exception $e) {
            $platform->update([
                'last_sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Failed to sync '{$platform->name}': " . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync YouTube data
     */
    protected function syncYouTube(Platform $platform): bool
    {
        // TODO: Implement YouTube sync
        // Example: SyncYouTubeDataJob::dispatch($platform->id);
        throw new \Exception('YouTube sync not yet implemented. Please configure the YouTube Data API integration.');
    }

    /**
     * Sync Instagram data
     */
    protected function syncInstagram(Platform $platform): bool
    {
        if ($platform->sync_method === 'csv') {
            throw new \Exception('Instagram is configured for CSV upload. Please use the "Upload CSV" button to import your Instagram Insights data.');
        }

        if ($platform->sync_method === 'scraping') {
            // TODO: Implement scraping with warnings
            throw new \Exception('Instagram scraping not yet implemented. This feature requires expensive residential proxies ($50-200/month) and violates Instagram ToS. Account ban risk is high.');
        }

        // Fallback
        throw new \Exception('Instagram sync method not configured. Please edit the platform and choose CSV upload (recommended) or scraping (risky).');
    }

    /**
     * Sync LinkedIn data
     */
    protected function syncLinkedIn(Platform $platform): bool
    {
        // TODO: Implement LinkedIn sync
        throw new \Exception('LinkedIn sync not yet implemented. Please configure the LinkedIn API integration.');
    }

    /**
     * Sync TikTok data
     */
    protected function syncTikTok(Platform $platform): bool
    {
        // TODO: Implement TikTok sync
        throw new \Exception('TikTok sync not yet implemented. Please configure the TikTok API integration.');
    }

    /**
     * Sync Matomo data
     */
    protected function syncMatomo(Platform $platform): bool
    {
        // Dispatch Matomo sync job for last 30 days
        \App\Jobs\SyncMatomoDataJob::dispatch($platform->id);
        return true;
    }

    /**
     * Sync Google Analytics data
     */
    protected function syncGoogleAnalytics(Platform $platform): bool
    {
        // TODO: Implement Google Analytics sync
        throw new \Exception('Google Analytics sync not yet implemented. Please configure the Google Analytics API integration.');
    }

    /**
     * Generic sync for other platforms
     */
    protected function syncGeneric(Platform $platform): bool
    {
        throw new \Exception("Automatic sync not available for '{$platform->type}'. Please configure a custom sync job or use manual data import.");
    }

    /**
     * Upload and import CSV data for a platform (primarily Instagram).
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadCsv(Request $request, $id)
    {
        $platform = Platform::where('user_id', Auth::id())
            ->findOrFail($id);

        // Validate that this is a CSV-based platform
        if ($platform->sync_method !== 'csv') {
            return response()->json([
                'success' => false,
                'message' => 'This platform is not configured for CSV upload.',
            ], 400);
        }

        // Validate file upload
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // Max 10MB
        ]);

        try {
            $file = $request->file('csv_file');
            $filePath = $file->getRealPath();

            // Use the Instagram CSV Importer service
            if ($platform->type === 'instagram') {
                $importer = new \App\Services\Instagram\InstagramCsvImporter();
                $result = $importer->importCsv($filePath, $platform->id);

                // Build message based on what was imported
                $metricName = $result['metric_name'] ?? 'Unknown';
                $message = "✓ {$metricName}: {$result['metrics_created']} metrics imported";

                if ($result['content_items_created'] > 0) {
                    $message .= ", {$result['content_items_created']} content items created";
                }

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'result' => $result,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => "CSV upload not implemented for platform type: {$platform->type}",
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to import CSV: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
