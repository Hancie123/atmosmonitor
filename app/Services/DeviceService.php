<?php

namespace App\Services;

use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\DataTransferObjects\ProvisionedDevice;
use App\Models\Device;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Device lifecycle: provisioning, token management, authentication, revocation.
 */
class DeviceService
{
    public const TOKEN_PREFIX = 'atm_';

    public function __construct(private readonly DeviceRepositoryInterface $devices) {}

    /**
     * @return Collection<int, Device>
     */
    public function all(): Collection
    {
        return $this->devices->allWithRelations();
    }

    public function provision(string $name, ?int $locationId = null, string $model = 'ESP32'): ProvisionedDevice
    {
        $token = $this->generateToken();

        $device = $this->devices->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'model' => $model,
            'location_id' => $locationId,
            'token_hash' => $this->hash($token),
        ]);

        return new ProvisionedDevice($device, $token);
    }

    /**
     * Issue a new token, invalidating the previous one immediately. Also re-activates a revoked device.
     */
    public function rotateToken(Device $device): ProvisionedDevice
    {
        $token = $this->generateToken();

        $this->devices->update($device, [
            'token_hash' => $this->hash($token),
            'revoked_at' => null,
        ]);

        return new ProvisionedDevice($device, $token);
    }

    public function assignLocation(Device $device, ?int $locationId): Device
    {
        return $this->devices->update($device, ['location_id' => $locationId]);
    }

    public function revoke(Device $device): Device
    {
        return $this->devices->revoke($device);
    }

    public function delete(Device $device): void
    {
        $this->devices->delete($device);
    }

    /**
     * Resolve an active device from a bearer token. Returns null for unknown or revoked tokens.
     */
    public function authenticate(#[\SensitiveParameter] string $token): ?Device
    {
        if (! str_starts_with($token, self::TOKEN_PREFIX)) {
            return null;
        }

        $device = $this->devices->findByTokenHash($this->hash($token));

        return $device && ! $device->isRevoked() ? $device : null;
    }

    public function findByUuid(string $uuid): ?Device
    {
        return $this->devices->findByUuid($uuid);
    }

    private function generateToken(): string
    {
        return self::TOKEN_PREFIX.Str::random(40);
    }

    private function hash(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
