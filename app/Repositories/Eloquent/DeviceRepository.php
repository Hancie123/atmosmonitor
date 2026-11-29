<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Models\Device;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Device>
 */
class DeviceRepository extends BaseRepository implements DeviceRepositoryInterface
{
    public function __construct(Device $model)
    {
        parent::__construct($model);
    }

    public function allWithRelations(): Collection
    {
        return $this->query()
            ->with(['location', 'latestReading'])
            ->orderByRaw('revoked_at IS NOT NULL')
            ->orderBy('name')
            ->get();
    }

    public function findByUuid(string $uuid): ?Device
    {
        return $this->query()->where('uuid', $uuid)->first();
    }

    public function findByTokenHash(string $hash): ?Device
    {
        return $this->query()->where('token_hash', $hash)->first();
    }

    public function recordHeartbeat(Device $device, ?string $ip, ?string $firmwareVersion): Device
    {
        return $this->update($device, array_filter([
            'last_seen_at' => now(),
            'last_ip' => $ip,
            'firmware_version' => $firmwareVersion,
        ], fn ($value) => $value !== null));
    }

    public function revoke(Device $device): Device
    {
        return $this->update($device, ['revoked_at' => now()]);
    }

    public function countSeenSince(CarbonInterface $since): int
    {
        return $this->query()->whereNull('revoked_at')->where('last_seen_at', '>=', $since)->count();
    }
}
