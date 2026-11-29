<?php

namespace App\Contracts\Repositories;

use App\Models\Device;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends RepositoryInterface<Device>
 */
interface DeviceRepositoryInterface extends RepositoryInterface
{
    /**
     * @return Collection<int, Device>
     */
    public function allWithRelations(): Collection;

    public function findByUuid(string $uuid): ?Device;

    public function findByTokenHash(string $hash): ?Device;

    public function recordHeartbeat(Device $device, ?string $ip, ?string $firmwareVersion): Device;

    public function revoke(Device $device): Device;

    /**
     * Active devices that reported since the given time.
     */
    public function countSeenSince(CarbonInterface $since): int;
}
