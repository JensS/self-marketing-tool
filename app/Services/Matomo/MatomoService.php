<?php

namespace App\Services\Matomo;

use App\Models\Platform;
use App\Models\Metric;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MatomoService
{
    protected Platform $platform;
    protected string $matomoUrl;
    protected string $siteId;
    protected string $authToken;

    public function __construct(Platform $platform)
    {
        $this->platform = $platform;

        $credentials = $platform->credentials;

        if (!isset($credentials['matomo_url']) || !isset($credentials['site_id']) || !isset($credentials['auth_token'])) {
            throw new \Exception('Matomo credentials are incomplete. Please ensure matomo_url, site_id, and auth_token are configured.');
        }

        $this->matomoUrl = rtrim($credentials['matomo_url'], '/');
        $this->siteId = $credentials['site_id'];
        $this->authToken = $credentials['auth_token'];
    }

    /**
     * Sync analytics data from Matomo for a date range.
     *
     * @param string $dateFrom Format: YYYY-MM-DD
     * @param string $dateTo Format: YYYY-MM-DD
     * @return array
     */
    public function syncData(string $dateFrom, string $dateTo): array
    {
        $metrics = [];
        $metricsCreated = 0;

        try {
            // Fetch daily metrics for the date range
            $data = $this->fetchMetrics($dateFrom, $dateTo);

            if (empty($data)) {
                Log::warning("No Matomo data returned for platform {$this->platform->id}");
                return [
                    'success' => false,
                    'message' => 'No data returned from Matomo API',
                    'metrics_created' => 0,
                ];
            }

            // Process each day's data
            foreach ($data as $date => $dayData) {
                $recordedAt = Carbon::parse($date)->toDateString();

                // Store various metrics
                if (isset($dayData['nb_visits'])) {
                    $this->storeMetric('visits', $dayData['nb_visits'], $recordedAt);
                    $metricsCreated++;
                }

                if (isset($dayData['nb_pageviews'])) {
                    $this->storeMetric('views', $dayData['nb_pageviews'], $recordedAt);
                    $metricsCreated++;
                }

                if (isset($dayData['nb_actions'])) {
                    $this->storeMetric('actions', $dayData['nb_actions'], $recordedAt);
                    $metricsCreated++;
                }

                if (isset($dayData['nb_uniq_visitors'])) {
                    $this->storeMetric('unique_visitors', $dayData['nb_uniq_visitors'], $recordedAt);
                    $metricsCreated++;
                }

                if (isset($dayData['bounce_rate'])) {
                    $this->storeMetric('bounce_rate', round($dayData['bounce_rate'], 2), $recordedAt);
                    $metricsCreated++;
                }

                if (isset($dayData['avg_time_on_site'])) {
                    $this->storeMetric('avg_time_on_site', round($dayData['avg_time_on_site']), $recordedAt);
                    $metricsCreated++;
                }
            }

            return [
                'success' => true,
                'message' => "Successfully synced Matomo data",
                'metrics_created' => $metricsCreated,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ];

        } catch (\Exception $e) {
            Log::error("Matomo sync failed for platform {$this->platform->id}: " . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Matomo sync failed: ' . $e->getMessage(),
                'metrics_created' => $metricsCreated,
            ];
        }
    }

    /**
     * Fetch metrics from Matomo API.
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     */
    protected function fetchMetrics(string $dateFrom, string $dateTo): array
    {
        $url = $this->matomoUrl . '/index.php';

        $params = [
            'module' => 'API',
            'method' => 'VisitsSummary.get',
            'idSite' => $this->siteId,
            'period' => 'day',
            'date' => $dateFrom . ',' . $dateTo,
            'format' => 'json',
            'token_auth' => $this->authToken,
        ];

        $response = Http::timeout(30)->get($url, $params);

        if (!$response->successful()) {
            throw new \Exception("Matomo API request failed with status {$response->status()}: {$response->body()}");
        }

        $data = $response->json();

        if (isset($data['result']) && $data['result'] === 'error') {
            throw new \Exception("Matomo API error: " . ($data['message'] ?? 'Unknown error'));
        }

        return $data;
    }

    /**
     * Store a metric in the database.
     *
     * @param string $metricType
     * @param int|float $value
     * @param string $recordedAt
     * @return void
     */
    protected function storeMetric(string $metricType, $value, string $recordedAt): void
    {
        Metric::updateOrCreate(
            [
                'platform_id' => $this->platform->id,
                'metric_type' => $metricType,
                'recorded_at' => $recordedAt,
            ],
            [
                'value' => $value,
            ]
        );
    }

    /**
     * Test the Matomo connection.
     *
     * @return array
     */
    public function testConnection(): array
    {
        try {
            $url = $this->matomoUrl . '/index.php';

            $params = [
                'module' => 'API',
                'method' => 'API.getMatomoVersion',
                'format' => 'json',
                'token_auth' => $this->authToken,
            ];

            $response = Http::timeout(10)->get($url, $params);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => "Connection failed with status {$response->status()}",
                ];
            }

            $data = $response->json();

            if (isset($data['result']) && $data['result'] === 'error') {
                return [
                    'success' => false,
                    'message' => $data['message'] ?? 'Unknown error',
                ];
            }

            return [
                'success' => true,
                'message' => "Connected to Matomo version: " . ($data['value'] ?? 'Unknown'),
                'version' => $data['value'] ?? null,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed: ' . $e->getMessage(),
            ];
        }
    }
}
