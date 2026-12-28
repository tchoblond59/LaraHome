<?php

namespace App\Devices;

use App\Sensor;
use LaraHome\Contracts\Devices\DeviceInterface;

final readonly class LegacyDevice implements DeviceInterface
{
    public function __construct(public Sensor $sensor) {}

    public function id(): string
    {
        return (string) $this->sensor->getKey();
    }
}
