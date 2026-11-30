<?php

namespace App\Http\Controllers\Internal\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateDevice;
use App\Http\Requests\Internal\AuthenticateDeviceTokenRequest;
use App\Http\Requests\Internal\IngestTelemetryRequest;
use App\Http\Requests\Internal\RecordHeartbeatRequest;
use App\Models\Device;
use App\Services\DeviceService;
use App\Services\TelemetryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Service-to-service API used by the telemetry microservices:
 *
 *  - ingestion  → authenticate   (resolve a device bearer token; results are cached at the edge)
 *  - processor  → heartbeat / telemetry  (persist queued device traffic)
 *
 * Core stays the system of record for devices and readings.
 */
class DeviceGatewayController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly TelemetryService $telemetry,
    ) {}

    /**
     * POST /api/internal/v1/devices/authenticate
     */
    public function authenticate(AuthenticateDeviceTokenRequest $request): JsonResponse
    {
        $device = $this->devices->authenticate($request->validated('token'));

        if (! $device) {
            return response()->json(['message' => 'Invalid or revoked device token.'], 404);
        }

        return response()->json([
            'device' => $this->devicePayload($device),
            'report_interval_seconds' => config('atmosmonitor.device_report_interval'),
        ]);
    }

    /**
     * POST /api/internal/v1/devices/{device}/heartbeat
     */
    public function heartbeat(RecordHeartbeatRequest $request): Response
    {
        $this->telemetry->heartbeat($this->routedDevice($request), $request->validated('ip'), $request->validated('firmware'));

        return response()->noContent();
    }

    /**
     * POST /api/internal/v1/devices/{device}/telemetry
     *
     * Idempotent: readings are upserted on (device, recorded_at), so redelivered messages are harmless.
     */
    public function telemetry(IngestTelemetryRequest $request): JsonResponse
    {
        $model = $request->device();
        $model->loadMissing('location');

        $result = $this->telemetry->ingest(
            $model,
            $request->measurements(),
            $request->validated('ip'),
            $request->validated('firmware'),
        );

        return response()->json([
            'accepted' => $result->accepted,
            'peak_us_aqi' => $result->peakUsAqi,
            'peak_recorded_at' => $result->peakRecordedAt
                ? CarbonImmutable::parse($result->peakRecordedAt, 'UTC')->toIso8601ZuluString()
                : null,
            'device' => [
                ...$this->devicePayload($model),
                'location_name' => $model->location?->name,
            ],
        ]);
    }

    /**
     * @return array{uuid: string, name: string, location_id: int|null}
     */
    private function devicePayload(Device $device): array
    {
        return [
            'uuid' => $device->uuid,
            'name' => $device->name,
            'location_id' => $device->location_id,
        ];
    }

    private function routedDevice(RecordHeartbeatRequest $request): Device
    {
        return $request->attributes->get(AuthenticateDevice::ATTRIBUTE);
    }
}
