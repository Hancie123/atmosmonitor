<?php

namespace App\Models;

use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int|null $location_id
 * @property string $name
 * @property string $model
 * @property string $token_hash
 * @property string|null $firmware_version
 * @property string|null $last_ip
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $revoked_at
 */
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    /** A device is considered offline after this many minutes without telemetry. */
    public const OFFLINE_AFTER_MINUTES = 10;

    protected $fillable = [
        'uuid',
        'location_id',
        'name',
        'model',
        'token_hash',
        'firmware_version',
        'last_ip',
        'last_seen_at',
        'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<SensorReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    /**
     * @return HasOne<SensorReading, $this>
     */
    public function latestReading(): HasOne
    {
        return $this->hasOne(SensorReading::class)->ofMany('recorded_at', 'max');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function status(): string
    {
        return match (true) {
            $this->isRevoked() => 'revoked',
            $this->last_seen_at === null => 'never_seen',
            $this->last_seen_at->lt(now()->subMinutes(self::OFFLINE_AFTER_MINUTES)) => 'offline',
            default => 'online',
        };
    }
}
