<?php

namespace Tchoblond59\LaraLight;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\LaraLight\Models\LaraLight;

final class LaraLightPlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'tchoblond59/laralight';
    public const TYPE = self::ID.':light';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'LaraLight', 'Éclairage MySensors');
    }

    public function devices(): array
    {
        return ['light' => Dimmer::class];
    }

    public function deviceAliases(): array
    {
        return [LaraLight::class => 'light'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('light', 'Éclairage', 'dimmer')];
    }
}
