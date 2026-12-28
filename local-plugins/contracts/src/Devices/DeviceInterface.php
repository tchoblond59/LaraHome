<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Devices;

interface DeviceInterface
{
    /** Stable instance ID within the host, independent of the transport address. */
    public function id(): string;
}
