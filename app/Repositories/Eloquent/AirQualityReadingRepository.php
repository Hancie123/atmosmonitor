<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\AirQualityReadingRepositoryInterface;
use App\DataTransferObjects\AirQualityMeasurement;
use App\Models\AirQualityReading;
use App\Models\Location;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<AirQualityReading>
 */
class AirQualityReadingRepository extends BaseRepository implements AirQualityReadingRepositoryInterface
{
    public function __construct(AirQualityReading $model)
    {
        parent::__construct($model);
    }

    public function upsertForLocation(Location $location, array $measurements): int
    {
        if ($measurements === []) {
            return 0;
        }

        $now = now()->toDateTimeString();

        $rows = collect($measurements)
            ->map(fn (AirQualityMeasurement $measurement) => [
                ...$measurement->toArray(),
                'location_id' => $location->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->keyBy('measured_at')
            ->values()
            ->all();

        return $this->query()->upsert(
            $rows,
            uniqueBy: ['location_id', 'measured_at'],
            update: [...AirQualityReading::POLLUTANTS, 'us_aqi', 'european_aqi', 'updated_at'],
        );
    }

    public function latestForLocation(Location $location): ?AirQualityReading
    {
        return $this->query()
            ->whereBelongsTo($location)
            ->latest('measured_at')
            ->first();
    }

    public function historyForLocation(Location $location, CarbonInterface $since): Collection
    {
        return $this->query()
            ->whereBelongsTo($location)
            ->where('measured_at', '>=', $since)
            ->orderBy('measured_at')
            ->get();
    }

    public function aqiSeriesSince(CarbonInterface $since): array
    {
        return $this->query()
            ->where('measured_at', '>=', $since)
            ->orderBy('measured_at')
            ->get(['location_id', 'us_aqi'])
            ->groupBy('location_id')
            ->map(fn ($rows) => $rows->pluck('us_aqi')->all())
            ->all();
    }
}
