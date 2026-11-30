<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the service-to-service API with a shared bearer secret.
 * The API is disabled entirely when no secret is configured.
 */
class AuthenticateInternalService
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('atmosmonitor.internal_token');
        $given = $request->bearerToken();

        if (! is_string($expected) || $expected === '' || ! is_string($given) || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Invalid service credentials.'], 401);
        }

        return $next($request);
    }
}
