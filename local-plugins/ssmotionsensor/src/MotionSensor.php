<?php

namespace Tchoblond59\SSMotionSensor;

use App\Sensor;
use App\SensorState;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;

final readonly class MotionSensor implements HasState
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public function state(): DeviceState
    {
        $motion = SensorState::reading($this->sensor, 16, $this->readings);
        $detected = match ($motion?->value) {
            '1' => true,
            '0' => false,
            default => null,
        };

        return new DeviceState($this->id(), ['detected' => $detected],
            lastSeen: $motion?->received_at?->toDateTimeImmutable());
    }
}
