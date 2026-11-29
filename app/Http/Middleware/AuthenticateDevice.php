<?php

namespace App\Http\Middleware;

use App\Services\DeviceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates IoT devices by bearer token and exposes the device as a request attribute.
 */
class AuthenticateDevice
{
    public const ATTRIBUTE = 'device';

    public function __construct(private readonly DeviceService $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token ? $this->devices->authenticate($token) : null;

        if (! $device) {
            return response()
                ->json(['message' => 'Invalid or revoked device token.'], 401)
                ->header('WWW-Authenticate', 'Bearer realm="atmosmonitor-devices"');
        }

        $request->attributes->set(self::ATTRIBUTE, $device);

        return $next($request);
    }
}
