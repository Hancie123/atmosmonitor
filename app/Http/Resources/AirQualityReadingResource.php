<?php

namespace App\Http\Resources;

use App\Models\AirQualityReading;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AirQualityReading
 */
class AirQualityReadingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'measured_at' => $this->measured_at->toIso8601ZuluString(),
            'us_aqi' => $this->us_aqi,
            'european_aqi' => $this->european_aqi,
            'category' => $this->category()?->toArray(),
            'pollutants' => [
                'pm2_5' => $this->pm2_5,
                'pm10' => $this->pm10,
                'ozone' => $this->ozone,
                'nitrogen_dioxide' => $this->nitrogen_dioxide,
                'sulphur_dioxide' => $this->sulphur_dioxide,
                'carbon_monoxide' => $this->carbon_monoxide,
            ],
        ];
    }
}
