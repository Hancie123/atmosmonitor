<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\LocationRepositoryInterface;
use App\DataTransferObjects\GeocodedLocation;
use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Location>
 */
class LocationRepository extends BaseRepository implements LocationRepositoryInterface
{
    public function __construct(Location $model)
    {
        parent::__construct($model);
    }

    public function allWithLatestReading(): Collection
    {
        return $this->query()
            ->with(['latestReading', 'latestSensorReading'])
            ->orderByDesc('is_favorite')
            ->orderBy('name')
            ->get();
    }

    public function findByCoordinates(float $latitude, float $longitude): ?Location
    {
        return $this->query()
            ->where('latitude', round($latitude, 6))
            ->where('longitude', round($longitude, 6))
            ->first();
    }

    public function firstOrCreateFromGeocoded(GeocodedLocation $location): Location
    {
        return $this->query()->firstOrCreate(
            ['latitude' => $location->latitude, 'longitude' => $location->longitude],
            $location->toArray(),
        );
    }

    public function toggleFavorite(Location $location): Location
    {
        return $this->update($location, ['is_favorite' => ! $location->is_favorite]);
    }

    public function markSynced(Location $location): Location
    {
        return $this->update($location, ['last_synced_at' => now()]);
    }
}
