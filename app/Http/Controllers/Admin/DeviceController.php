<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDeviceRequest;
use App\Http\Requests\Admin\UpdateDeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Device;
use App\Services\AirQualityService;
use App\Services\DeviceService;
use App\Services\TelemetryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly TelemetryService $telemetry,
        private readonly AirQualityService $airQuality,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Devices/Index', [
            'devices' => DeviceResource::collection($this->devices->all())->resolve(),
            'locations' => $this->locationOptions(),
            'apiEndpoint' => url('/api/v1/telemetry'),
        ]);
    }

    public function show(Device $device): Response
    {
        $device->load(['location', 'latestReading']);

        return Inertia::render('Admin/Devices/Show', [
            'device' => DeviceResource::make($device)->resolve(),
            'history' => SensorReadingResource::collection($this->telemetry->deviceHistory($device))->resolve(),
            'locations' => $this->locationOptions(),
            'apiEndpoint' => url('/api/v1/telemetry'),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $provisioned = $this->devices->provision(
            $request->validated('name'),
            $request->validated('location_id'),
            $request->validated('model') ?: 'ESP32',
        );

        return to_route('admin.devices.show', $provisioned->device)
            ->with('success', "Device \"{$provisioned->device->name}\" registered. Copy the token now — it will not be shown again.")
            ->with('device_token', $provisioned->plainToken);
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        $this->devices->assignLocation($device, $request->validated('location_id'));

        return back()->with('success', 'Device location updated.');
    }

    public function rotateToken(Device $device): RedirectResponse
    {
        $provisioned = $this->devices->rotateToken($device);

        return back()
            ->with('success', 'New token issued. The previous token no longer works.')
            ->with('device_token', $provisioned->plainToken);
    }

    public function revoke(Device $device): RedirectResponse
    {
        $this->devices->revoke($device);

        return back()->with('success', "Access revoked for \"{$device->name}\".");
    }

    public function destroy(Device $device): RedirectResponse
    {
        $name = $device->name;
        $this->devices->delete($device);

        return to_route('admin.devices.index')->with('success', "Device \"{$name}\" and its readings were deleted.");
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
