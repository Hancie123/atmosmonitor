<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'external_id' => fake()->unique()->numberBetween(1, 9_999_999),
            'name' => fake()->city(),
            'region' => fake()->state(),
            'country' => fake()->country(),
            'country_code' => fake()->countryCode(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'timezone' => fake()->timezone(),
            'is_favorite' => false,
            'last_synced_at' => now(),
        ];
    }

    public function favorite(): static
    {
        return $this->state(['is_favorite' => true]);
    }
}
