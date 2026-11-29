<?php

namespace App\Models;

use App\Enums\AqiCategory;
use Database\Factories\AirQualityReadingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $location_id
 * @property Carbon $measured_at
 * @property int|null $us_aqi
 * @property int|null $european_aqi
 * @property float|null $pm2_5
 * @property float|null $pm10
 * @property float|null $ozone
 * @property float|null $nitrogen_dioxide
 * @property float|null $sulphur_dioxide
 * @property float|null $carbon_monoxide
 */
class AirQualityReading extends Model
{
    /** @use HasFactory<AirQualityReadingFactory> */
    use HasFactory, Prunable;

    /**
     * Pollutant columns stored per reading (µg/m³ unless stated otherwise).
     */
    public const POLLUTANTS = [
        'pm2_5',
        'pm10',
        'ozone',
        'nitrogen_dioxide',
        'sulphur_dioxide',
        'carbon_monoxide',
    ];

    protected $fillable = [
        'location_id',
        'measured_at',
        'us_aqi',
        'european_aqi',
        'pm2_5',
        'pm10',
        'ozone',
        'nitrogen_dioxide',
        'sulphur_dioxide',
        'carbon_monoxide',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'us_aqi' => 'integer',
            'european_aqi' => 'integer',
            'pm2_5' => 'float',
            'pm10' => 'float',
            'ozone' => 'float',
            'nitrogen_dioxide' => 'float',
            'sulphur_dioxide' => 'float',
            'carbon_monoxide' => 'float',
        ];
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
     * Readings older than the configured retention window are pruned
     * by the scheduled `model:prune` command.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where(
            'measured_at',
            '<',
            now()->subDays(config('atmosmonitor.reading_retention_days')),
        );
    }
}
