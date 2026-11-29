<?php

namespace App\Http\Resources;

use App\Models\SensorReading;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SensorReading
 */
class SensorReadingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'device_id' => $this->device_id,
            'measured_at' => $this->recorded_at->toIso8601ZuluString(),
            'us_aqi' => $this->us_aqi,
            'category' => $this->category()?->toArray(),
            'metrics' => [
                'pm1_0' => $this->pm1_0,
                'pm2_5' => $this->pm2_5,
                'pm10' => $this->pm10,
                'co2' => $this->co2,
                'tvoc' => $this->tvoc,
                'temperature' => $this->temperature,
                'humidity' => $this->humidity,
                'pressure' => $this->pressure,
                'rssi' => $this->rssi,
            ],
        ];
    }
}
