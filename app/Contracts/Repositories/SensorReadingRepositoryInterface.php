<?php

namespace App\Contracts\Repositories;

use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends RepositoryInterface<SensorReading>
 */
interface SensorReadingRepositoryInterface extends RepositoryInterface
{
    /**
     * Insert or update rows keyed by (device_id, recorded_at).
     *
     * @param  list<array<string, mixed>>  $rows  Column => value, excluding device/location/timestamps.
     * @return int Rows affected.
     */
    public function upsertForDevice(Device $device, array $rows): int;

    /**
     * @return Collection<int, SensorReading>
     */
    public function historyForLocation(Location $location, CarbonInterface $since): Collection;

    /**
     * @return Collection<int, SensorReading>
     */
    public function historyForDevice(Device $device, CarbonInterface $since, int $limit = 500): Collection;

    public function countSince(CarbonInterface $since): int;
}
