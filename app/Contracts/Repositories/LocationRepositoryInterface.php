<?php

namespace App\Contracts\Repositories;

use App\DataTransferObjects\GeocodedLocation;
use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends RepositoryInterface<Location>
 */
interface LocationRepositoryInterface extends RepositoryInterface
{
    /**
     * All tracked locations with their most recent reading, favourites first.
     *
     * @return Collection<int, Location>
     */
    public function allWithLatestReading(): Collection;

    public function findByCoordinates(float $latitude, float $longitude): ?Location;

    /**
     * Persist a geocoded location, or return the existing record at the same coordinates.
     */
    public function firstOrCreateFromGeocoded(GeocodedLocation $location): Location;

    public function toggleFavorite(Location $location): Location;

    public function markSynced(Location $location): Location;
}
