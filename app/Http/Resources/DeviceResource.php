<?php

namespace App\Http\Resources;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class DeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'model' => $this->model,
            'status' => $this->status(),
            'firmware_version' => $this->firmware_version,
            'last_ip' => $this->last_ip,
            'last_seen_at' => $this->last_seen_at?->toIso8601ZuluString(),
            'revoked_at' => $this->revoked_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'location' => $this->whenLoaded('location', fn () => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->displayName(),
            ] : null),
            'latest_reading' => $this->whenLoaded('latestReading', fn () => $this->latestReading
                ? SensorReadingResource::make($this->latestReading)->resolve($request)
                : null),
        ];
    }
}
