<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDeviceRequest;
use App\Http\Requests\Admin\UpdateDeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Device;
use App\Services\AirQualityService;
use App\Services\DeviceService;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Device management for the SPA. Plain device tokens appear only in the
 * response to provisioning or rotation and are never stored or returned again.
 */
class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly TelemetryService $telemetry,
        private readonly AirQualityService $airQuality,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'devices' => DeviceResource::collection($this->devices->all())->resolve(),
            'locations' => $this->locationOptions(),
            'apiEndpoint' => url('/api/v1/telemetry'),
        ]);
    }

    public function show(Device $device): JsonResponse
    {
        $device->load(['location', 'latestReading']);

        return response()->json([
            'device' => DeviceResource::make($device)->resolve(),
            'history' => SensorReadingResource::collection($this->telemetry->deviceHistory($device))->resolve(),
            'locations' => $this->locationOptions(),
            'apiEndpoint' => url('/api/v1/telemetry'),
        ]);
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $provisioned = $this->devices->provision(
            $request->validated('name'),
            $request->validated('location_id'),
            $request->validated('model') ?: 'ESP32',
        );

        return response()->json([
            'data' => $this->deviceData($provisioned->device),
            'token' => $provisioned->plainToken,
            'message' => "Device \"{$provisioned->device->name}\" registered. Copy the token now — it will not be shown again.",
        ], 201)->header('Cache-Control', 'no-store');
    }

    public function update(UpdateDeviceRequest $request, Device $device): JsonResponse
    {
        $device = $this->devices->assignLocation($device, $request->validated('location_id'));

        return response()->json([
            'data' => $this->deviceData($device),
            'message' => 'Device location updated.',
        ]);
    }

    public function rotateToken(Device $device): JsonResponse
    {
        $provisioned = $this->devices->rotateToken($device);

        return response()->json([
            'data' => $this->deviceData($provisioned->device),
            'token' => $provisioned->plainToken,
            'message' => 'New token issued. The previous token no longer works.',
        ])->header('Cache-Control', 'no-store');
    }

    public function revoke(Device $device): JsonResponse
    {
        $device = $this->devices->revoke($device);

        return response()->json([
            'data' => $this->deviceData($device),
            'message' => "Access revoked for \"{$device->name}\".",
        ]);
    }

    public function destroy(Device $device): Response
    {
        $this->devices->delete($device);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function deviceData(Device $device): array
    {
        return DeviceResource::make($device->load(['location', 'latestReading']))->resolve();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function locationOptions(): array
    {
        return $this->airQuality->trackedLocations()
            ->map(fn ($location) => ['id' => $location->id, 'name' => $location->displayName()])
            ->values()
            ->all();
    }
}
