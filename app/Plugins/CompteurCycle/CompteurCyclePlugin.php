<?php

namespace App\Plugins\CompteurCycle;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use UgoWarembourg\Compteurcycle\Models\CompteurCycle;

final class CompteurCyclePlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'ugowarembourg/compteurcycle';
    public const TYPE = self::ID.':counter';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'CompteurCycle', 'Compteur de cycles MySensors');
    }

    public function devices(): array
    {
        return ['counter' => CycleDevice::class];
    }

    public function deviceAliases(): array
    {
        return [CompteurCycle::class => 'counter'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('counter', 'Compteur de cycles', 'cycles')];
    }
}
