<?php

namespace Tchoblond59\SSRollerShutter;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;

final class SSRollerShutterPlugin implements ProvidesWidgets, HasDeviceAliases, \LaraHome\Contracts\Plugins\HasLifecycle
{
    public const ID = 'tchoblond59/ssrollershutter';
    public const TYPE = self::ID.':shutter';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSRollerShutter', 'Volet MySensors');
    }

    public function devices(): array
    {
        return ['shutter' => Shutter::class];
    }

    public function deviceAliases(): array
    {
        return [SSRollerShutter::class => 'shutter'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('shutter', 'Volet', 'shutter')];
    }

    public function onEnable(): void
    {
        (new Seeders\RollerShutterStateSeeder())->run();
    }

    public function onDisable(): void
    {
        // Keep the last known position and state identifiers.
    }
}
