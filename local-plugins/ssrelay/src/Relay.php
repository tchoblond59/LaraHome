<?php

namespace Tchoblond59\SSRelay;

use LaraHome\Contracts\Actions\CommandPublisher;
use LaraHome\Contracts\Actions\ProvidesActions;
use LaraHome\Contracts\Capabilities\Switchable;
use LaraHome\Contracts\Data\CommandResult;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;
use LaraHome\Contracts\Devices\StateReader;

final readonly class Relay implements HasState, Switchable, ProvidesActions
{
    public function __construct(
        private string $deviceId,
        private StateReader $reader,
        private CommandPublisher $publisher,
    ) {}

    public function id(): string
    {
        return $this->deviceId;
    }

    public function state(): DeviceState
    {
        return $this->reader->read();
    }

    public function isOn(): ?bool
    {
        return $this->state()->state['on'] ?? null;
    }

    public function actions(): array
    {
        return [new RelayAction($this, true), new RelayAction($this, false)];
    }

    public function turnOn(): CommandResult
    {
        return $this->publisher->publish('on');
    }

    public function turnOff(): CommandResult
    {
        return $this->publisher->publish('off');
    }
}
