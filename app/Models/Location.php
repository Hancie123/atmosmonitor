<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $external_id
 * @property string $name
 * @property string|null $region
 * @property string|null $country
 * @property string|null $country_code
 * @property float $latitude
 * @property float $longitude
 * @property string $timezone
 * @property bool $is_favorite
 * @property Carbon|null $last_synced_at
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    protected $fillable = [
        'external_id',
        'name',
        'region',
        'country',
        'country_code',
        'latitude',
        'longitude',
        'timezone',
        'is_favorite',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'external_id' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_favorite' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AirQualityReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(AirQualityReading::class);
    }

    /**
     * @return HasOne<AirQualityReading, $this>
     */
    public function latestReading(): HasOne
    {
        return $this->hasOne(AirQualityReading::class)->ofMany('measured_at', 'max');
    }

    /**
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Most recent on-site sensor reading from any device at this location.
     *
     * @return HasOne<SensorReading, $this>
     */
    public function latestSensorReading(): HasOne
    {
        return $this->hasOne(SensorReading::class)->ofMany('recorded_at', 'max');
    }

    public function displayName(): string
    {
        return collect([$this->name, $this->region, $this->country])
            ->filter()
            ->unique()
            ->implode(', ');
    }
}
