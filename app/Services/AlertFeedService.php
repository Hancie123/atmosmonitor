<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Log;

/**
 * Reads recent AQI alerts from the alerts microservice.
 *
 * This is a synchronous dependency, so it degrades gracefully: a slow or unavailable
 * alerts service yields an empty feed instead of breaking the admin dashboard.
 */
class AlertFeedService
{
    public function __construct(private readonly HttpFactory $http) {}

    public function isEnabled(): bool
    {
        return filled(config('atmosmonitor.alerts.url'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(int $limit = 5): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $timeout = config('atmosmonitor.alerts.timeout');

        try {
            $response = $this->http
                ->baseUrl(config('atmosmonitor.alerts.url'))
                ->acceptJson()
                ->connectTimeout($timeout)
                ->timeout($timeout)
                ->get('/api/alerts', ['limit' => $limit]);
        } catch (ConnectionException $e) {
            Log::warning('Alerts service unreachable', ['error' => $e->getMessage()]);

            return [];
        }

        if ($response->failed()) {
            Log::warning('Alerts service returned an error', ['status' => $response->status()]);

            return [];
        }

        return array_values((array) $response->json('data', []));
    }
}
