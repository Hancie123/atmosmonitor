<?php

namespace App\Http\Resources;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'region' => $this->region,
            'country' => $this->country,
            'country_code' => $this->country_code,
            'display_name' => $this->displayName(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'timezone' => $this->timezone,
            'is_favorite' => $this->is_favorite,
            'last_synced_at' => $this->last_synced_at?->toIso8601ZuluString(),
            'latest_reading' => $this->whenLoaded(
                'latestReading',
                fn () => $this->latestReading
                    ? AirQualityReadingResource::make($this->latestReading)->resolve($request)
                    : null,
            ),
            'latest_sensor_reading' => $this->whenLoaded(
                'latestSensorReading',
                fn () => $this->latestSensorReading
                    ? SensorReadingResource::make($this->latestSensorReading)->resolve($request)
                    : null,
            ),
        ];
    }
}
