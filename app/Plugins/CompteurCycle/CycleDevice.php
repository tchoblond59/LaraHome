<?php

namespace App\Plugins\CompteurCycle;

use App\Devices\CycleCounter;
use App\Devices\DashboardAction;
use App\Devices\LoadsDashboardReadings;
use App\Sensor;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Actions\ProvidesActions;
use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;

final readonly class CycleDevice implements HasState, ProvidesActions, LoadsDashboardReadings
{
    public const COMMANDS = [208 => 'start', 209 => 'stop', 210 => 'restart'];

    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public static function readings(Collection $sensorIds): Collection
    {
        return CompteurCycleConfig::with('compteurCycleState')
            ->whereIn('sensor_id', $sensorIds)->get()->keyBy('sensor_id');
    }

    private function configuration(): ?CompteurCycleConfig
    {
        $rows = $this->readings ?? self::readings(collect([$this->sensor->id]));

        return $rows->get($this->sensor->id);
    }

    public function state(): DeviceState
    {
        $config = $this->configuration();

        return new DeviceState($this->id(), [
            'cycles' => $config ? (int) $config->nb_cycles : null,
            'description' => $config?->compteurCycleState?->name,
        ]);
    }

    public function actions(): array
    {
        if (! $this->configuration()) {
            return [];
        }

        $labels = ['start' => 'Démarrer', 'stop' => 'Arrêter', 'restart' => 'Redémarrer'];
        $actions = [];
        foreach (self::COMMANDS as $code => $id) {
            $actions[] = new DashboardAction(
                CompteurCyclePlugin::ID,
                new ActionDefinition($id, $labels[$id]),
                fn () => [],
                fn () => CycleCounter::findOrFail($this->sensor->id)->sendStart($code),
            );
        }

        return $actions;
    }
}
