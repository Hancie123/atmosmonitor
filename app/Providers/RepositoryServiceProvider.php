<?php

namespace App\Providers;

use App\Contracts\Repositories\AirQualityReadingRepositoryInterface;
use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Contracts\Repositories\SensorReadingRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\AirQualityProviderInterface;
use App\Repositories\Eloquent\AirQualityReadingRepository;
use App\Repositories\Eloquent\DeviceRepository;
use App\Repositories\Eloquent\LocationRepository;
use App\Repositories\Eloquent\SensorReadingRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Services\AirQuality\OpenMeteoAirQualityProvider;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Binds persistence and provider contracts to their concrete implementations.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        LocationRepositoryInterface::class => LocationRepository::class,
        AirQualityReadingRepositoryInterface::class => AirQualityReadingRepository::class,
        DeviceRepositoryInterface::class => DeviceRepository::class,
        SensorReadingRepositoryInterface::class => SensorReadingRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
    ];

    public function register(): void
    {
        $this->app->bind(AirQualityProviderInterface::class, fn ($app) => new OpenMeteoAirQualityProvider(
            $app->make(HttpFactory::class),
            $app['config']->get('atmosmonitor.provider'),
        ));
    }
}
