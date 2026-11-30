<?php

namespace App\Http\Requests\Internal;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Heartbeat relayed by the processor on behalf of a device. `ip` is the device's address as seen at the edge.
 */
class RecordHeartbeatRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ip' => ['nullable', 'ip'],
            'firmware' => ['nullable', 'string', 'max:40'],
        ];
    }
}
