<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Devices;

use LaraHome\Contracts\Data\DeviceState;

interface HasState extends DeviceInterface
{
    public function state(): DeviceState;
}
