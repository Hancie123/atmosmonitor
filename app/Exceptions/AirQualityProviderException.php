<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Raised when the upstream air-quality provider is unreachable or returns invalid data.
 */
class AirQualityProviderException extends RuntimeException
{
    public static function requestFailed(string $endpoint, ?Throwable $previous = null): self
    {
        return new self("Air quality provider request to [{$endpoint}] failed.", 502, $previous);
    }

    public static function invalidResponse(string $endpoint, string $reason): self
    {
        return new self("Air quality provider returned an invalid response from [{$endpoint}]: {$reason}", 502);
    }
}
