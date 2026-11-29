<?php

namespace Database\Factories;

use App\Models\AirQualityReading;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AirQualityReading>
 */
class AirQualityReadingFactory extends Factory
{
    protected $model = AirQualityReading::class;

    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'measured_at' => now()->startOfHour(),
            'us_aqi' => fake()->numberBetween(10, 180),
            'european_aqi' => fake()->numberBetween(10, 100),
            'pm2_5' => fake()->randomFloat(2, 1, 80),
            'pm10' => fake()->randomFloat(2, 1, 120),
            'ozone' => fake()->randomFloat(2, 10, 150),
            'nitrogen_dioxide' => fake()->randomFloat(2, 1, 60),
            'sulphur_dioxide' => fake()->randomFloat(2, 0, 20),
            'carbon_monoxide' => fake()->randomFloat(2, 100, 1500),
        ];
    }
}
