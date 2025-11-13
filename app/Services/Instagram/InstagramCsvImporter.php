<?php

namespace App\Services\Instagram;

use App\Models\ContentItem;
use App\Models\ContentMetric;
use App\Models\Metric;
use App\Models\Platform;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Instagram CSV Importer Service
 *
 * PRIMARY and RECOMMENDED method for importing Instagram data.
 * This service is 100% compliant with Instagram's Terms of Service.
 *
 * How to use:
 * 1. User exports Instagram Insights from Instagram app or business.instagram.com
 * 2. User uploads CSV file through the UI
 * 3. This service parses and stores the data
 *
 * Supported CSV formats:
 * - Instagram Insights export (posts, stories, reels)
 * - Account overview metrics
 * - Audience insights
 *
 * SAFE: No scraping, no ban risk, fully compliant.
 */
class InstagramCsvImporter
{
    /**
     * Import Instagram data from CSV file.
     *
     * Processes uploaded Instagram Insights CSV and stores metrics in database.
     *
     * @param string $filePath Absolute path to uploaded CSV file
     * @param int $platformId Platform ID for the Instagram account
     * @return array Import results with counts and errors
     * @throws Exception If file cannot be read or parsed
     */
    public function importCsv(string $filePath, int $platformId): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("CSV file not found: {$filePath}");
        }

        $platform = Platform::findOrFail($platformId);

        if ($platform->type !== 'instagram') {
            throw new Exception("Platform type must be 'instagram', got '{$platform->type}'");
        }

        try {
            Log::info('Starting Instagram CSV import', [
                'platform_id' => $platformId,
                'file_path' => $filePath,
            ]);

            // Update platform sync status
            $platform->update([
                'last_sync_status' => 'syncing',
                'sync_error_message' => null,
            ]);

            // Read and parse CSV
            $csvData = $this->readCsvFile($filePath);
            $parsedData = $this->parseCsvData($csvData);

            // Store metrics in database
            $result = $this->storeMetrics($parsedData, $platformId);

            // Update platform sync status
            $platform->update([
                'last_synced_at' => now(),
                'last_sync_status' => 'success',
            ]);

            Log::info('Instagram CSV import completed', [
                'platform_id' => $platformId,
                'result' => $result,
            ]);

            return $result;

        } catch (Exception $e) {
            $platform->update([
                'last_sync_status' => 'failed',
                'sync_error_message' => $e->getMessage(),
            ]);

            Log::error('Instagram CSV import failed', [
                'platform_id' => $platformId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Read CSV file and return as array.
     *
     * Handles both UTF-8 and UTF-16 encoded files (Instagram exports use UTF-16).
     *
     * @param string $filePath Path to CSV file
     * @return array CSV data as array of rows
     * @throws Exception If file cannot be read
     */
    protected function readCsvFile(string $filePath): array
    {
        $csvData = [];

        // Read file content and detect encoding
        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new Exception("Unable to read CSV file: {$filePath}");
        }

        // Check for UTF-16 BOM and convert to UTF-8
        if (substr($content, 0, 2) === "\xFF\xFE" || substr($content, 0, 2) === "\xFE\xFF") {
            // UTF-16 detected
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16');
        }

        // Remove BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Parse CSV from string
        $lines = explode("\n", $content);

        if (empty($lines)) {
            throw new Exception('CSV file is empty');
        }

        // Skip first line if it's "sep=," (Excel separator declaration)
        if (isset($lines[0]) && stripos($lines[0], 'sep=') === 0) {
            array_shift($lines);
        }

        // Extract metric name if present (Instagram format: line 1 is metric name)
        $metricName = null;
        if (isset($lines[0]) && !str_contains($lines[0], ',')) {
            $metricName = trim($lines[0], " \t\n\r\0\x0B\"");
            array_shift($lines);
        }

        // Parse CSV data
        $rows = array_map(function($line) {
            return str_getcsv($line, ',', '"', '\\');
        }, $lines);
        $rows = array_filter($rows, function($row) {
            return !empty($row) && !empty(array_filter($row));
        });

        if (empty($rows)) {
            throw new Exception('CSV file contains no data');
        }

        // Get header row
        $header = array_shift($rows);
        $header = array_map(function ($col) {
            return strtolower(trim($col, " \t\n\r\0\x0B\""));
        }, $header);

        // Parse data rows
        foreach ($rows as $row) {
            if (count($row) === count($header)) {
                $rowData = array_combine($header, array_map(function($val) {
                    return trim($val, " \t\n\r\0\x0B\"");
                }, $row));
                $rowData['_metric_name'] = $metricName;
                $csvData[] = $rowData;
            }
        }

        return $csvData;
    }

    /**
     * Parse CSV data and normalize into standard format.
     *
     * Detects CSV type (posts, account metrics, audience insights) and
     * normalizes data into a consistent structure for storage.
     *
     * @param array $csvData Raw CSV data
     * @return array Parsed and normalized data
     */
    public function parseCsvData(array $csvData): array
    {
        if (empty($csvData)) {
            return [
                'type' => 'unknown',
                'account_metrics' => [],
                'content_items' => [],
                'errors' => ['CSV data is empty'],
            ];
        }

        // Detect CSV type based on column headers and metric name
        $headers = array_keys($csvData[0]);
        $metricName = $csvData[0]['_metric_name'] ?? null;
        $csvType = $this->detectCsvType($headers, $metricName);

        $result = [
            'type' => $csvType,
            'metric_name' => $metricName,
            'account_metrics' => [],
            'content_items' => [],
            'errors' => [],
        ];

        switch ($csvType) {
            case 'account_metrics':
                $result['account_metrics'] = $this->parseAccountMetricsData($csvData, $metricName);
                break;

            case 'posts':
                $result['content_items'] = $this->parsePostsData($csvData);
                break;

            case 'stories':
                $result['content_items'] = $this->parseStoriesData($csvData);
                break;

            case 'reels':
                $result['content_items'] = $this->parseReelsData($csvData);
                break;

            case 'account_overview':
                $result['account_metrics'] = $this->parseAccountOverviewData($csvData);
                break;

            default:
                $result['errors'][] = "Unknown CSV type. Headers found: " . implode(', ', $headers);
        }

        Log::info('CSV data parsed', [
            'type' => $csvType,
            'metric_name' => $metricName,
            'account_metrics_count' => count($result['account_metrics']),
            'content_items_count' => count($result['content_items']),
            'errors_count' => count($result['errors']),
        ]);

        return $result;
    }

    /**
     * Detect CSV type based on column headers and metric name.
     *
     * @param array $headers CSV column headers
     * @param string|null $metricName Metric name from CSV
     * @return string CSV type identifier
     */
    protected function detectCsvType(array $headers, ?string $metricName = null): string
    {
        $headerString = implode(',', $headers);

        // Instagram account-level metrics format: "Date","Primary"
        if (in_array('date', $headers) && in_array('primary', $headers)) {
            return 'account_metrics';
        }

        // Check for common Instagram Insights export patterns (post-level data)
        if (str_contains($headerString, 'permalink') || str_contains($headerString, 'post')) {
            if (str_contains($headerString, 'reel')) {
                return 'reels';
            }
            if (str_contains($headerString, 'story') || str_contains($headerString, 'stories')) {
                return 'stories';
            }
            return 'posts';
        }

        if (str_contains($headerString, 'follower') || str_contains($headerString, 'reach')) {
            return 'account_overview';
        }

        return 'unknown';
    }

    /**
     * Parse Instagram account-level metrics data from CSV.
     *
     * Format: "Date","Primary" with metric name in metadata
     * Examples: Views, Reach, Content interactions, Instagram follows, Link clicks
     *
     * @param array $csvData Raw CSV data
     * @param string|null $metricName Metric name from CSV
     * @return array Normalized metrics data
     */
    protected function parseAccountMetricsData(array $csvData, ?string $metricName): array
    {
        $metrics = [];

        // Map Instagram metric names to our standardized metric types
        $metricTypeMap = [
            'views' => 'profile_views',
            'reach' => 'reach',
            'content interactions' => 'engagement',
            'instagram follows' => 'followers_gained',
            'instagram link clicks' => 'link_clicks',
            'follows' => 'followers_gained',
            'link clicks' => 'link_clicks',
            'interactions' => 'engagement',
        ];

        // Normalize metric name
        $normalizedMetricName = strtolower($metricName ?? 'unknown');
        $metricType = $metricTypeMap[$normalizedMetricName] ?? strtolower(str_replace(' ', '_', $metricName ?? 'unknown'));

        foreach ($csvData as $row) {
            try {
                $date = $this->parseDate($row['date'] ?? null);
                $value = (int) ($row['primary'] ?? 0);

                // Only store non-zero values
                if ($value > 0 && $date) {
                    $metrics[] = [
                        'date' => $date,
                        'metric_type' => $metricType,
                        'value' => $value,
                    ];
                }
            } catch (Exception $e) {
                Log::warning('Error parsing Instagram account metric row', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $metrics;
    }

    /**
     * Parse Instagram posts data from CSV.
     *
     * @param array $csvData Raw CSV data
     * @return array Normalized post data
     */
    protected function parsePostsData(array $csvData): array
    {
        $posts = [];

        foreach ($csvData as $row) {
            try {
                $posts[] = [
                    'external_id' => $row['permalink'] ?? null,
                    'type' => 'post',
                    'title' => $this->truncate($row['caption'] ?? '', 100),
                    'description' => $row['caption'] ?? null,
                    'url' => $row['permalink'] ?? null,
                    'published_at' => $this->parseDate($row['date'] ?? $row['published'] ?? null),
                    'metrics' => [
                        'impressions' => (int) ($row['impressions'] ?? $row['reach'] ?? 0),
                        'reach' => (int) ($row['reach'] ?? 0),
                        'engagement' => (int) ($row['engagement'] ?? $row['likes'] ?? 0),
                        'likes' => (int) ($row['likes'] ?? 0),
                        'comments' => (int) ($row['comments'] ?? 0),
                        'shares' => (int) ($row['shares'] ?? 0),
                        'saves' => (int) ($row['saves'] ?? 0),
                    ],
                ];
            } catch (Exception $e) {
                Log::warning('Error parsing Instagram post row', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $posts;
    }

    /**
     * Parse Instagram stories data from CSV.
     *
     * @param array $csvData Raw CSV data
     * @return array Normalized story data
     */
    protected function parseStoriesData(array $csvData): array
    {
        $stories = [];

        foreach ($csvData as $row) {
            try {
                $stories[] = [
                    'external_id' => $row['permalink'] ?? uniqid('story_'),
                    'type' => 'story',
                    'title' => 'Story - ' . ($row['date'] ?? 'Unknown date'),
                    'url' => $row['permalink'] ?? null,
                    'published_at' => $this->parseDate($row['date'] ?? null),
                    'metrics' => [
                        'impressions' => (int) ($row['impressions'] ?? 0),
                        'reach' => (int) ($row['reach'] ?? 0),
                        'exits' => (int) ($row['exits'] ?? 0),
                        'replies' => (int) ($row['replies'] ?? 0),
                        'taps_forward' => (int) ($row['taps forward'] ?? $row['taps_forward'] ?? 0),
                        'taps_back' => (int) ($row['taps back'] ?? $row['taps_back'] ?? 0),
                    ],
                ];
            } catch (Exception $e) {
                Log::warning('Error parsing Instagram story row', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $stories;
    }

    /**
     * Parse Instagram reels data from CSV.
     *
     * @param array $csvData Raw CSV data
     * @return array Normalized reel data
     */
    protected function parseReelsData(array $csvData): array
    {
        $reels = [];

        foreach ($csvData as $row) {
            try {
                $reels[] = [
                    'external_id' => $row['permalink'] ?? null,
                    'type' => 'reel',
                    'title' => $this->truncate($row['caption'] ?? '', 100),
                    'description' => $row['caption'] ?? null,
                    'url' => $row['permalink'] ?? null,
                    'published_at' => $this->parseDate($row['date'] ?? null),
                    'metrics' => [
                        'plays' => (int) ($row['plays'] ?? $row['views'] ?? 0),
                        'reach' => (int) ($row['reach'] ?? 0),
                        'likes' => (int) ($row['likes'] ?? 0),
                        'comments' => (int) ($row['comments'] ?? 0),
                        'shares' => (int) ($row['shares'] ?? 0),
                        'saves' => (int) ($row['saves'] ?? 0),
                    ],
                ];
            } catch (Exception $e) {
                Log::warning('Error parsing Instagram reel row', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $reels;
    }

    /**
     * Parse account overview metrics from CSV.
     *
     * @param array $csvData Raw CSV data
     * @return array Normalized account metrics
     */
    protected function parseAccountOverviewData(array $csvData): array
    {
        $metrics = [];

        foreach ($csvData as $row) {
            try {
                $date = $this->parseDate($row['date'] ?? $row['day'] ?? null);

                $metrics[] = [
                    'date' => $date,
                    'followers' => (int) ($row['followers'] ?? $row['follower count'] ?? 0),
                    'following' => (int) ($row['following'] ?? 0),
                    'reach' => (int) ($row['reach'] ?? 0),
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'profile_visits' => (int) ($row['profile visits'] ?? $row['profile_visits'] ?? 0),
                    'website_clicks' => (int) ($row['website clicks'] ?? $row['website_clicks'] ?? 0),
                    'email_contacts' => (int) ($row['email contacts'] ?? $row['email_contacts'] ?? 0),
                ];
            } catch (Exception $e) {
                Log::warning('Error parsing Instagram account overview row', [
                    'row' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $metrics;
    }

    /**
     * Store parsed metrics in database.
     *
     * @param array $data Parsed data from parseCsvData()
     * @param int $platformId Platform ID
     * @return array Storage results with counts
     */
    public function storeMetrics(array $data, int $platformId): array
    {
        $metricsCreated = 0;
        $contentItemsCreated = 0;
        $contentItemsUpdated = 0;
        $errors = $data['errors'] ?? [];

        // Store account metrics
        foreach ($data['account_metrics'] as $metric) {
            try {
                Metric::updateOrCreate(
                    [
                        'platform_id' => $platformId,
                        'metric_type' => $metric['metric_type'],
                        'recorded_at' => $metric['date'],
                    ],
                    [
                        'value' => $metric['value'],
                    ]
                );
                $metricsCreated++;
            } catch (Exception $e) {
                $errors[] = "Failed to store metric: " . $e->getMessage();
                Log::error('Failed to store Instagram metric', [
                    'metric' => $metric,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Store content items and their metrics
        foreach ($data['content_items'] as $item) {
            try {
                // Find or create content item
                $contentItem = ContentItem::where('platform_id', $platformId)
                    ->where('external_id', $item['external_id'])
                    ->first();

                if (!$contentItem) {
                    $contentItem = ContentItem::create([
                        'platform_id' => $platformId,
                        'external_id' => $item['external_id'],
                        'type' => $item['type'],
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'url' => $item['url'],
                        'published_at' => $item['published_at'],
                    ]);
                    $contentItemsCreated++;
                } else {
                    $contentItemsUpdated++;
                }

                // Store content metrics
                foreach ($item['metrics'] as $metricName => $metricValue) {
                    if ($metricValue > 0) {
                        ContentMetric::create([
                            'content_item_id' => $contentItem->id,
                            'metric_type' => $metricName,
                            'value' => $metricValue,
                            'recorded_at' => now(),
                        ]);
                    }
                }

            } catch (Exception $e) {
                $errors[] = "Failed to store content item: " . $e->getMessage();
                Log::error('Failed to store Instagram content item', [
                    'item' => $item,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => empty($errors),
            'csv_type' => $data['type'],
            'metrics_created' => $metricsCreated,
            'content_items_created' => $contentItemsCreated,
            'content_items_updated' => $contentItemsUpdated,
            'errors' => $errors,
        ];
    }

    /**
     * Parse date string to datetime or return null.
     *
     * @param string|null $dateString Date string
     * @return string|null Formatted datetime
     */
    protected function parseDate(?string $dateString): ?string
    {
        if (empty($dateString)) {
            return null;
        }

        try {
            return date('Y-m-d H:i:s', strtotime($dateString));
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Truncate string to specified length.
     *
     * @param string $string String to truncate
     * @param int $length Maximum length
     * @return string Truncated string
     */
    protected function truncate(string $string, int $length): string
    {
        if (strlen($string) <= $length) {
            return $string;
        }

        return substr($string, 0, $length - 3) . '...';
    }
}
