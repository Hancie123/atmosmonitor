<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Services\DeviceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the `{device}` route parameter for internal calls and exposes it the same way
 * AuthenticateDevice does, so the public-API form requests can be reused unchanged.
 * Unknown devices return 404 and revoked devices return 410. Callers treat both as permanent failures.
 */
class ResolveInternalDevice
{
    public function __construct(private readonly DeviceService $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $parameter = $request->route('device');
        $device = $parameter instanceof Device ? $parameter : $this->devices->findByUuid((string) $parameter);

        if (! $device) {
            return response()->json(['message' => 'Device not found.'], 404);
        }

        if ($device->isRevoked()) {
            return response()->json(['message' => 'Device has been revoked.'], 410);
        }

        $request->attributes->set(AuthenticateDevice::ATTRIBUTE, $device);

        return $next($request);
    }
}
