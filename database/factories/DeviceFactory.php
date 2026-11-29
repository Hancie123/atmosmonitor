<?php

namespace Database\Factories;

use App\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'name' => 'ESP32 '.fake()->unique()->bothify('Node-##??'),
            'model' => 'ESP32',
            'token_hash' => hash('sha256', 'atm_'.Str::random(40)),
            'firmware_version' => '1.0.0',
            'last_seen_at' => now(),
        ];
    }

    /**
     * Use a known plain token (for tests).
     */
    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => hash('sha256', $token)]);
    }

    public function revoked(): static
    {
        return $this->state(['revoked_at' => now()]);
    }
}
