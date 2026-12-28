<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Devices;

use LaraHome\Contracts\Data\DeviceState;

/** Bound to one device. Never infer observations from issued commands. */
interface StateReader
{
    public function read(): DeviceState;
}
