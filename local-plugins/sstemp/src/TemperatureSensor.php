<?php

namespace Tchoblond59\SSTemp;

use App\Sensor;
use App\SensorState;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;

final readonly class TemperatureSensor implements HasState
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public function state(): DeviceState
    {
        $temperature = SensorState::reading($this->sensor, 0, $this->readings);
        $humidity = SensorState::reading($this->sensor, 1, $this->readings);

        return new DeviceState($this->id(), [
            'temperature' => is_numeric($temperature?->value) ? (float) $temperature->value : null,
            'humidity' => is_numeric($humidity?->value) ? (float) $humidity->value : null,
        ], lastSeen: $temperature?->received_at?->toDateTimeImmutable());
    }
}
