<?php

namespace Tchoblond59\SSCompteur;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use Tchoblond59\SSCompteur\Models\SSCompteur;

final class SSCompteurPlugin implements ProvidesWidgets, HasDeviceAliases
{
    public const ID = 'tchoblond59/sscompteur';
    public const TYPE = self::ID.':meter';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSCompteur', 'Énergie du mois MySensors');
    }

    public function devices(): array
    {
        return ['meter' => EnergyMeter::class];
    }

    public function deviceAliases(): array
    {
        return [SSCompteur::class => 'meter'];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('meter', 'Énergie du mois', 'energy')];
    }
}
