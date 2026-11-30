<?php

namespace Tests\Feature;

use App\Services\AlertFeedService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertFeedServiceTest extends TestCase
{
    public function test_feed_is_disabled_without_alerts_url(): void
    {
        config(['atmosmonitor.alerts.url' => null]);
        Http::preventStrayRequests();

        $feed = app(AlertFeedService::class);

        $this->assertFalse($feed->isEnabled());
        $this->assertSame([], $feed->recent());
    }

    public function test_recent_alerts_are_read_from_alerts_service(): void
    {
        config(['atmosmonitor.alerts.url' => 'http://alerts:3002']);
        Http::fake([
            'alerts:3002/api/alerts*' => Http::response(['data' => [['id' => 'a1', 'us_aqi' => 172]]]),
        ]);

        $alerts = app(AlertFeedService::class)->recent(3);

        $this->assertSame([['id' => 'a1', 'us_aqi' => 172]], $alerts);
        Http::assertSent(fn ($request) => $request['limit'] === 3);
    }

    public function test_unavailable_alerts_service_degrades_to_empty_feed(): void
    {
        config(['atmosmonitor.alerts.url' => 'http://alerts:3002']);

        Http::fake(['*' => Http::response('boom', 503)]);
        $this->assertSame([], app(AlertFeedService::class)->recent());

        Http::fake(['*' => fn () => throw new ConnectionException('timed out')]);
        $this->assertSame([], app(AlertFeedService::class)->recent());
    }
}
