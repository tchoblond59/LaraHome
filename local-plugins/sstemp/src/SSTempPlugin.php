<?php

namespace Tchoblond59\SSTemp;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\SSTemp\Models\SSTemp;

final class SSTempPlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'tchoblond59/sstemp';
    public const TYPE = self::ID.':temperature';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSTemp', 'Température MySensors');
    }

    public function devices(): array
    {
        return ['temperature' => TemperatureSensor::class];
    }

    public function deviceAliases(): array
    {
        return [SSTemp::class => 'temperature'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('temperature', 'Température', 'thermometer')];
    }
}
