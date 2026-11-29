<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Services\DeviceService;
use Illuminate\Console\Command;

/**
 * Headless device provisioning (e.g. from a provisioning script / CI).
 */
class CreateDeviceCommand extends Command
{
    protected $signature = 'atmos:device:create
        {name : Human-readable device name}
        {--location= : Location ID to attach the device to}
        {--model=ESP32 : Hardware model}';

    protected $description = 'Register a field device and print its API token (shown once)';

    public function handle(DeviceService $devices, LocationRepositoryInterface $locations): int
    {
        $locationId = $this->option('location') !== null ? (int) $this->option('location') : null;

        if ($locationId !== null && ! $locations->find($locationId)) {
            $this->components->error("Location [{$locationId}] not found.");

            return self::FAILURE;
        }

        $provisioned = $devices->provision($this->argument('name'), $locationId, $this->option('model'));

        $this->components->info("Device [{$provisioned->device->name}] registered.");
        $this->components->twoColumnDetail('UUID', $provisioned->device->uuid);
        $this->components->twoColumnDetail('Endpoint', url('/api/v1/telemetry'));
        $this->components->twoColumnDetail('Token', $provisioned->plainToken);
        $this->components->warn('Store the token in the device configuration now. It cannot be retrieved later.');

        return self::SUCCESS;
    }
}
