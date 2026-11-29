<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Exceptions\AirQualityProviderException;
use App\Models\Location;
use App\Services\AirQualityService;
use Illuminate\Console\Command;

class SyncAirQualityCommand extends Command
{
    protected $signature = 'atmos:sync {--location= : Sync a single location by ID}';

    protected $description = 'Fetch the latest air quality readings for tracked locations';

    public function handle(AirQualityService $airQuality, LocationRepositoryInterface $locations): int
    {
        if ($id = $this->option('location')) {
            $location = $locations->find((int) $id);

            if (! $location) {
                $this->components->error("Location [{$id}] not found.");

                return self::FAILURE;
            }

            try {
                $reading = $airQuality->sync($location);
            } catch (AirQualityProviderException $e) {
                $this->components->error($e->getMessage());

                return self::FAILURE;
            }

            $this->components->info("Synced {$location->displayName()} (US AQI: ".($reading?->us_aqi ?? 'n/a').').');

            return self::SUCCESS;
        }

        $result = $airQuality->syncAll(function (Location $location, bool $ok) {
            $this->components->twoColumnDetail($location->displayName(), $ok ? '<fg=green>OK</>' : '<fg=red>FAILED</>');
        });

        $this->newLine();
        $this->components->info("Synced: {$result['synced']}, failed: {$result['failed']}.");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
