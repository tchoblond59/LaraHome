<?php

namespace Tchoblond59\SSMotionSensor;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\SSMotionSensor\Models\SSMotionSensor;

final class SSMotionSensorPlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'tchoblond59/ssmotionsensor';
    public const TYPE = self::ID.':motion';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSMotionSensor', 'Présence MySensors');
    }

    public function devices(): array
    {
        return ['motion' => MotionSensor::class];
    }

    public function deviceAliases(): array
    {
        return [SSMotionSensor::class => 'motion'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('motion', 'Présence', 'presence')];
    }
}
