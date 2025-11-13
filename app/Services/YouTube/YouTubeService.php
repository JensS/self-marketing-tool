<?php

namespace App\Services\YouTube;

use App\Models\ContentItem;
use App\Models\Metric;
use App\Models\Platform;
use Google\Client as GoogleClient;
use Google\Service\YouTube as GoogleYouTube;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * YouTube Data API v3 Integration Service
 *
 * This service handles all interactions with the YouTube Data API v3,
 * including fetching channel statistics and recent video data.
 *
 * API Quota: 10,000 units per day (free tier)
 * - channels.list: 1 unit
 * - search.list: 100 units
 * - videos.list: 1 unit per request
 *
 * Rate Limiting: Built-in sleep delays between requests to avoid hitting limits.
 */
class YouTubeService
{
    protected GoogleYouTube $youtube;
    protected string $apiKey;
    protected Platform $platform;

    /**
     * Create a new YouTubeService instance.
     *
     * @param Platform $platform The platform connection with credentials
     * @throws Exception If YouTube API key is not configured in platform
     */
    public function __construct(Platform $platform)
    {
        $this->platform = $platform;

        // Get API key from platform credentials (stored encrypted in database)
        $this->apiKey = $platform->credentials['api_key'] ?? null;

        if (empty($this->apiKey)) {
            throw new Exception('YouTube API key is not configured for this platform. Please add it in the platform settings.');
        }

        $client = new GoogleClient();
        $client->setDeveloperKey($this->apiKey);
        $client->setApplicationName(config('app.name'));

        $this->youtube = new GoogleYouTube($client);
    }

    /**
     * Get channel statistics for a given YouTube channel.
     *
     * Returns metrics including:
     * - Subscriber count
     * - Total video count
     * - Total view count
     * - Average views per video
     *
     * @param string $channelId YouTube Channel ID
     * @return array Channel statistics data
     * @throws Exception If API request fails
     */
    public function getChannelStats(string $channelId): array
    {
        try {
            Log::info('Fetching YouTube channel stats', ['channel_id' => $channelId]);

            $response = $this->youtube->channels->listChannels('snippet,statistics,contentDetails', [
                'id' => $channelId,
            ]);

            if (empty($response->getItems())) {
                throw new Exception("Channel not found: {$channelId}");
            }

            $channel = $response->getItems()[0];
            $statistics = $channel->getStatistics();
            $snippet = $channel->getSnippet();

            $subscriberCount = (int) $statistics->getSubscriberCount();
            $videoCount = (int) $statistics->getVideoCount();
            $viewCount = (int) $statistics->getViewCount();
            $averageViews = $videoCount > 0 ? round($viewCount / $videoCount) : 0;

            $stats = [
                'channel_id' => $channelId,
                'channel_title' => $snippet->getTitle(),
                'channel_description' => $snippet->getDescription(),
                'subscriber_count' => $subscriberCount,
                'video_count' => $videoCount,
                'view_count' => $viewCount,
                'average_views_per_video' => $averageViews,
                'thumbnail_url' => $snippet->getThumbnails()?->getHigh()?->getUrl() ?? null,
                'custom_url' => $snippet->getCustomUrl() ?? null,
                'published_at' => $snippet->getPublishedAt(),
            ];

            Log::info('YouTube channel stats fetched successfully', [
                'channel_id' => $channelId,
                'subscribers' => $subscriberCount,
                'videos' => $videoCount,
            ]);

            // Rate limiting: sleep for 1 second between requests
            sleep(1);

            return $stats;

        } catch (Exception $e) {
            Log::error('Failed to fetch YouTube channel stats', [
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get recent videos from a YouTube channel.
     *
     * Fetches the most recent videos with their full statistics including:
     * - Views, likes, comments
     * - Video metadata (title, description, thumbnail)
     * - Engagement metrics
     *
     * @param string $channelId YouTube Channel ID
     * @param int $maxResults Maximum number of videos to fetch (default: 10, max: 50)
     * @return array Array of video data
     * @throws Exception If API request fails
     */
    public function getRecentVideos(string $channelId, int $maxResults = 10): array
    {
        try {
            Log::info('Fetching recent YouTube videos', [
                'channel_id' => $channelId,
                'max_results' => $maxResults,
            ]);

            // Limit maxResults to 50 (YouTube API max)
            $maxResults = min($maxResults, 50);

            // First, get the uploads playlist ID
            $channelResponse = $this->youtube->channels->listChannels('contentDetails', [
                'id' => $channelId,
            ]);

            if (empty($channelResponse->getItems())) {
                throw new Exception("Channel not found: {$channelId}");
            }

            $uploadsPlaylistId = $channelResponse->getItems()[0]
                ->getContentDetails()
                ->getRelatedPlaylists()
                ->getUploads();

            // Get recent videos from uploads playlist
            $playlistItemsResponse = $this->youtube->playlistItems->listPlaylistItems(
                'snippet,contentDetails',
                [
                    'playlistId' => $uploadsPlaylistId,
                    'maxResults' => $maxResults,
                ]
            );

            $videoIds = [];
            foreach ($playlistItemsResponse->getItems() as $item) {
                $videoIds[] = $item->getContentDetails()->getVideoId();
            }

            if (empty($videoIds)) {
                return [];
            }

            // Rate limiting: sleep between requests
            sleep(2);

            // Get detailed statistics for all videos
            $videosResponse = $this->youtube->videos->listVideos(
                'snippet,statistics,contentDetails',
                [
                    'id' => implode(',', $videoIds),
                ]
            );

            $videos = [];
            foreach ($videosResponse->getItems() as $video) {
                $snippet = $video->getSnippet();
                $statistics = $video->getStatistics();
                $contentDetails = $video->getContentDetails();

                $viewCount = (int) ($statistics->getViewCount() ?? 0);
                $likeCount = (int) ($statistics->getLikeCount() ?? 0);
                $commentCount = (int) ($statistics->getCommentCount() ?? 0);

                // Calculate engagement rate: (likes + comments) / views * 100
                $engagementRate = $viewCount > 0
                    ? round((($likeCount + $commentCount) / $viewCount) * 100, 2)
                    : 0;

                $videos[] = [
                    'video_id' => $video->getId(),
                    'title' => $snippet->getTitle(),
                    'description' => $snippet->getDescription(),
                    'published_at' => $snippet->getPublishedAt(),
                    'thumbnail_url' => $snippet->getThumbnails()?->getHigh()?->getUrl() ?? null,
                    'duration' => $contentDetails->getDuration(),
                    'view_count' => $viewCount,
                    'like_count' => $likeCount,
                    'comment_count' => $commentCount,
                    'engagement_rate' => $engagementRate,
                    'url' => "https://www.youtube.com/watch?v={$video->getId()}",
                    'tags' => $snippet->getTags() ?? [],
                    'category_id' => $snippet->getCategoryId(),
                ];
            }

            Log::info('YouTube videos fetched successfully', [
                'channel_id' => $channelId,
                'video_count' => count($videos),
            ]);

            // Rate limiting: sleep after batch request
            sleep(1);

            return $videos;

        } catch (Exception $e) {
            Log::error('Failed to fetch YouTube videos', [
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Sync YouTube data to database for a given platform.
     *
     * This method fetches channel stats and recent videos, then stores them
     * in the database as Platform metrics and ContentItems.
     *
     * @param Platform $platform Platform instance (must be YouTube type)
     * @return array Sync results with counts
     * @throws Exception If platform is not YouTube type or sync fails
     */
    public function syncPlatformData(Platform $platform): array
    {
        if ($platform->type !== 'youtube') {
            throw new Exception("Platform type must be 'youtube', got '{$platform->type}'");
        }

        $credentials = $platform->credentials;
        $channelId = $credentials['channel_id'] ?? null;

        if (!$channelId) {
            throw new Exception('YouTube channel ID not found in platform credentials');
        }

        try {
            // Update platform sync status
            $platform->update([
                'last_sync_status' => 'syncing',
                'sync_error_message' => null,
            ]);

            // Fetch and store channel stats
            $channelStats = $this->getChannelStats($channelId);

            $metricsCreated = 0;
            foreach ([
                'subscriber_count',
                'video_count',
                'view_count',
                'average_views_per_video',
            ] as $metricType) {
                Metric::create([
                    'platform_id' => $platform->id,
                    'metric_type' => $metricType,
                    'value' => $channelStats[$metricType],
                    'recorded_at' => now(),
                ]);
                $metricsCreated++;
            }

            // Fetch and store recent videos
            $videos = $this->getRecentVideos($channelId, 20);

            $contentItemsCreated = 0;
            foreach ($videos as $videoData) {
                // Check if video already exists
                $existingContent = ContentItem::where('platform_id', $platform->id)
                    ->where('external_id', $videoData['video_id'])
                    ->first();

                if (!$existingContent) {
                    ContentItem::create([
                        'platform_id' => $platform->id,
                        'external_id' => $videoData['video_id'],
                        'type' => 'video',
                        'title' => $videoData['title'],
                        'description' => $videoData['description'],
                        'url' => $videoData['url'],
                        'thumbnail_url' => $videoData['thumbnail_url'],
                        'published_at' => $videoData['published_at'],
                    ]);
                    $contentItemsCreated++;
                }

                // Store/update video metrics
                Metric::create([
                    'platform_id' => $platform->id,
                    'metric_type' => 'video_views',
                    'value' => $videoData['view_count'],
                    'metadata' => [
                        'video_id' => $videoData['video_id'],
                        'likes' => $videoData['like_count'],
                        'comments' => $videoData['comment_count'],
                        'engagement_rate' => $videoData['engagement_rate'],
                    ],
                    'recorded_at' => now(),
                ]);
            }

            // Update platform sync status
            $platform->update([
                'last_synced_at' => now(),
                'last_sync_status' => 'success',
            ]);

            $result = [
                'success' => true,
                'metrics_created' => $metricsCreated,
                'content_items_created' => $contentItemsCreated,
                'videos_processed' => count($videos),
                'channel_stats' => $channelStats,
            ];

            Log::info('YouTube platform sync completed', [
                'platform_id' => $platform->id,
                'result' => $result,
            ]);

            return $result;

        } catch (Exception $e) {
            $platform->update([
                'last_sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error('YouTube platform sync failed', [
                'platform_id' => $platform->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
