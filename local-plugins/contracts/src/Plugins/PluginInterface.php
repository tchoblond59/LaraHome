<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Plugins;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Devices\DeviceInterface;

interface PluginInterface
{
    public function definition(): PluginDefinition;

    /** @return array<string, class-string<DeviceInterface>> Stable type ID => implementation. */
    public function devices(): array;
}
