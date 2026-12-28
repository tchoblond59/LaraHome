<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Capabilities;

use LaraHome\Contracts\Data\CommandResult;

interface Switchable
{
    public function turnOn(): CommandResult;

    public function turnOff(): CommandResult;

    /** Last reported state, or null until the first observation. */
    public function isOn(): ?bool;
}
