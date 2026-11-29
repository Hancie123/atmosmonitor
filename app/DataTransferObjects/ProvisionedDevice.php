<?php

namespace App\DataTransferObjects;

use App\Models\Device;

/**
 * A device together with its plain-text token. The token exists only here and is never persisted.
 */
final readonly class ProvisionedDevice
{
    public function __construct(
        public Device $device,
        #[\SensitiveParameter]
        public string $plainToken,
    ) {}
}
