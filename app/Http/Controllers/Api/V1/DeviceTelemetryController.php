<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateDevice;
use App\Http\Requests\Api\StoreTelemetryRequest;
use App\Models\Device;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints consumed by field devices (ESP32).
 */
class DeviceTelemetryController extends Controller
{
    public function __construct(private readonly TelemetryService $telemetry) {}

    /**
     * GET /api/v1/device — identity, configuration and server time (for devices without an RTC).
     */
    public function show(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get(AuthenticateDevice::ATTRIBUTE);

        $this->telemetry->heartbeat($device, $request->ip(), $request->header('X-Firmware-Version'));

        return response()->json($this->devicePayload($device));
    }

    /**
     * POST /api/v1/telemetry — ingest one reading or a batch.
     */
    public function store(StoreTelemetryRequest $request): JsonResponse
    {
        $device = $request->device();

        $result = $this->telemetry->ingest(
            $device,
            $request->measurements(),
            $request->ip(),
            $request->validated('firmware') ?? $request->header('X-Firmware-Version'),
        );

        return response()->json([
            'accepted' => $result->accepted,
            ...$this->devicePayload($device),
        ], 202);
    }

    /**
     * @return array<string, mixed>
     */
    private function devicePayload(Device $device): array
    {
        return [
            'device' => [
                'uuid' => $device->uuid,
                'name' => $device->name,
                'location_id' => $device->location_id,
            ],
            'server_time' => now()->toIso8601ZuluString(),
            'report_interval_seconds' => config('atmosmonitor.device_report_interval'),
        ];
    }
}
