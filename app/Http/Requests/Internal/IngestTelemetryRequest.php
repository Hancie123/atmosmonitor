<?php

namespace App\Http\Requests\Internal;

use App\Http\Requests\Api\StoreTelemetryRequest;

/**
 * Telemetry relayed by the processor service. It uses the same validation as the public device API
 * (core stays the authority on data rules), plus the device IP captured at the edge.
 */
class IngestTelemetryRequest extends StoreTelemetryRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ip' => ['nullable', 'ip'],
        ];
    }
}
