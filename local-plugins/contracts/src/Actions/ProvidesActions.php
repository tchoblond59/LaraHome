<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Actions;

use LaraHome\Contracts\Devices\DeviceInterface;

interface ProvidesActions extends DeviceInterface
{
    /** @return list<ActionInterface> Actions bound to this device. */
    public function actions(): array;
}
