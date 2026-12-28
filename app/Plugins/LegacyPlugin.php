<?php

namespace App\Plugins;

use App\Devices\LegacyDevice;
use App\Sensor;
use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Plugins\PluginInterface;
use LogicException;

final readonly class LegacyPlugin implements PluginInterface
{
    /** @param class-string<Sensor> $model */
    public function __construct(private string $id, private string $type, public string $model)
    {
        if (!is_subclass_of($model, Sensor::class)) {
            throw new LogicException("Invalid sensor model: $model");
        }
    }

    public function definition(): PluginDefinition
    {
        return new PluginDefinition($this->id, class_basename($this->model));
    }

    public function devices(): array
    {
        return [$this->type => LegacyDevice::class];
    }
}
