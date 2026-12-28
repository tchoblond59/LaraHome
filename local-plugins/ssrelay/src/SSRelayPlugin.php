<?php

namespace Tchoblond59\SSRelay;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\SSRelay\Models\SSRelay;

final class SSRelayPlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'tchoblond59/ssrelay';
    public const TYPE = self::ID.':relay';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSRelay', 'Relais MySensors simple ou temporisé');
    }

    public function devices(): array
    {
        return ['relay' => Relay::class];
    }

    public function deviceAliases(): array
    {
        return [SSRelay::class => 'relay'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('relay', 'Relais', 'switch', 'switchable')];
    }
}
