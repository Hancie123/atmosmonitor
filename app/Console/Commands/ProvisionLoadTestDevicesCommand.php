<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Services\DeviceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Registers a fleet of simulated devices for load testing and writes their tokens to a JSON
 * file that loadtest/k6/telemetry.js reads. The file holds live credentials: keep it out of Git,
 * and revoke the devices afterwards.
 */
class ProvisionLoadTestDevicesCommand extends Command
{
    protected $signature = 'atmos:loadtest:devices
        {count=50 : Number of simulated devices}
        {--location= : Location ID to attach the devices to}
        {--output=loadtest/devices.json : Where to write the device tokens}';

    protected $description = 'Provision simulated devices for load testing and export their tokens';

    public function handle(DeviceService $devices, LocationRepositoryInterface $locations): int
    {
        $count = (int) $this->argument('count');
        $locationId = $this->option('location') !== null ? (int) $this->option('location') : null;

        if ($count < 1 || $count > 10000) {
            $this->components->error('Count must be between 1 and 10000.');

            return self::FAILURE;
        }

        if ($locationId !== null && ! $locations->find($locationId)) {
            $this->components->error("Location [{$locationId}] not found.");

            return self::FAILURE;
        }

        $batch = now()->format('YmdHis');
        $exported = [];

        $this->withProgressBar(range(1, $count), function (int $index) use ($devices, $locationId, $batch, &$exported) {
            $provisioned = $devices->provision("loadtest-{$batch}-{$index}", $locationId, 'k6-sim');
            $exported[] = ['uuid' => $provisioned->device->uuid, 'token' => $provisioned->plainToken];
        });

        $output = $this->option('output');
        File::ensureDirectoryExists(dirname($output));
        File::put($output, json_encode($exported, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->newLine(2);
        $this->components->info("Provisioned {$count} devices. Tokens written to {$output}");
        $this->components->warn('This file contains live device tokens. Do not commit it, and revoke the devices after testing.');

        return self::SUCCESS;
    }
}
