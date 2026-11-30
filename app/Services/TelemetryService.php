<?php

namespace App\Services;

use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Contracts\Repositories\SensorReadingRepositoryInterface;
use App\DataTransferObjects\IngestedTelemetry;
use App\DataTransferObjects\SensorMeasurement;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Services\Aqi\UsAqiCalculator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Ingests and queries on-site device telemetry.
 */
class TelemetryService
{
    public function __construct(
        private readonly SensorReadingRepositoryInterface $readings,
        private readonly DeviceRepositoryInterface $devices,
        private readonly UsAqiCalculator $aqi,
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * Persist a batch of measurements for a device and record the heartbeat.
     *
     * @param  list<SensorMeasurement>  $measurements
     */
    public function ingest(Device $device, array $measurements, ?string $ip = null, ?string $firmwareVersion = null): IngestedTelemetry
    {
        $rows = array_map(fn (SensorMeasurement $m) => [
            ...$m->metrics,
            'recorded_at' => $m->recordedAt->toDateTimeString(),
            'us_aqi' => $this->aqi->overall($m->metric('pm2_5'), $m->metric('pm10')),
        ], $measurements);

        $this->db->transaction(function () use ($device, $rows, $ip, $firmwareVersion) {
            $this->readings->upsertForDevice($device, $rows);
            $this->devices->recordHeartbeat($device, $ip, $firmwareVersion);
        });

        return IngestedTelemetry::fromRows($rows);
    }

    public function heartbeat(Device $device, ?string $ip = null, ?string $firmwareVersion = null): Device
    {
        return $this->devices->recordHeartbeat($device, $ip, $firmwareVersion);
    }

    /**
     * @return array{devices_total: int, devices_online: int, readings_24h: int}
     */
    public function stats(): array
    {
        return [
            'devices_total' => $this->devices->count(),
            'devices_online' => $this->devices->countSeenSince(now()->subMinutes(Device::OFFLINE_AFTER_MINUTES)),
            'readings_24h' => $this->readings->countSince(now()->subDay()),
        ];
    }

    /**
     * @return Collection<int, SensorReading>
     */
    public function locationHistory(Location $location): Collection
    {
        return $this->readings->historyForLocation(
            $location,
            now()->subHours(config('atmosmonitor.history_hours')),
        );
    }

    /**
     * @return Collection<int, SensorReading>
     */
    public function deviceHistory(Device $device, int $hours = 24): Collection
    {
        return $this->readings->historyForDevice($device, now()->subHours($hours));
    }
}
