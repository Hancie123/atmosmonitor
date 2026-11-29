<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\SensorReadingRepositoryInterface;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<SensorReading>
 */
class SensorReadingRepository extends BaseRepository implements SensorReadingRepositoryInterface
{
    public function __construct(SensorReading $model)
    {
        parent::__construct($model);
    }

    public function upsertForDevice(Device $device, array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $now = now()->toDateTimeString();

        $rows = collect($rows)
            ->map(fn (array $row) => [
                ...$row,
                'device_id' => $device->id,
                'location_id' => $device->location_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            // A batch may contain the same timestamp twice; keep the last one.
            ->keyBy('recorded_at')
            ->values()
            ->all();

        return $this->query()->upsert(
            $rows,
            uniqueBy: ['device_id', 'recorded_at'],
            update: [...SensorReading::METRICS, 'us_aqi', 'location_id', 'updated_at'],
        );
    }

    public function historyForLocation(Location $location, CarbonInterface $since): Collection
    {
        return $this->query()
            ->whereBelongsTo($location)
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->get();
    }

    public function historyForDevice(Device $device, CarbonInterface $since, int $limit = 500): Collection
    {
        return $this->query()
            ->whereBelongsTo($device)
            ->where('recorded_at', '>=', $since)
            ->latest('recorded_at')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function countSince(CarbonInterface $since): int
    {
        return $this->query()->where('recorded_at', '>=', $since)->count();
    }
}
