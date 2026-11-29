<?php

namespace App\Models;

use App\Enums\AqiCategory;
use Database\Factories\SensorReadingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Telemetry reported by an on-site device (ESP32).
 *
 * @property int $id
 * @property int $device_id
 * @property int|null $location_id
 * @property Carbon $recorded_at
 * @property int|null $us_aqi
 * @property float|null $pm1_0
 * @property float|null $pm2_5
 * @property float|null $pm10
 * @property int|null $co2
 * @property int|null $tvoc
 * @property float|null $temperature
 * @property float|null $humidity
 * @property float|null $pressure
 * @property int|null $rssi
 */
class SensorReading extends Model
{
    /** @use HasFactory<SensorReadingFactory> */
    use HasFactory, Prunable;

    /** Metric columns a device may report. */
    public const METRICS = [
        'pm1_0',
        'pm2_5',
        'pm10',
        'co2',
        'tvoc',
        'temperature',
        'humidity',
        'pressure',
        'rssi',
    ];

    protected $fillable = [
        'device_id',
        'location_id',
        'recorded_at',
        'us_aqi',
        ...self::METRICS,
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'us_aqi' => 'integer',
            'pm1_0' => 'float',
            'pm2_5' => 'float',
            'pm10' => 'float',
            'co2' => 'integer',
            'tvoc' => 'integer',
            'temperature' => 'float',
            'humidity' => 'float',
            'pressure' => 'float',
            'rssi' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function category(): ?AqiCategory
    {
        return AqiCategory::fromUsAqi($this->us_aqi);
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where(
            'recorded_at',
            '<',
            now()->subDays(config('atmosmonitor.reading_retention_days')),
        );
    }
}
