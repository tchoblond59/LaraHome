<?php

namespace Tchoblond59\SSRollerShutter;

use App\Devices\DashboardAction;
use App\Devices\LoadsDashboardReadings;
use App\Sensor;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Actions\ProvidesActions;
use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\ActionParameter;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;
use LaraHome\Contracts\Enums\ParameterType;
use Tchoblond59\SSRollerShutter\Models\RollerShutterConfig;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;

final readonly class Shutter implements HasState, ProvidesActions, LoadsDashboardReadings
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public static function readings(Collection $sensorIds): Collection
    {
        return RollerShutterConfig::whereIn('sensor_id', $sensorIds)->get()->keyBy('sensor_id');
    }

    public function state(): DeviceState
    {
        $config = $this->readings !== null
            ? $this->readings->get($this->sensor->id)
            : RollerShutterConfig::firstWhere('sensor_id', $this->sensor->id);

        return new DeviceState($this->id(), [
            'position' => is_numeric($config?->percent) ? (int) $config->percent : null,
        ]);
    }

    public function actions(): array
    {
        $actions = [];
        foreach (['open' => 'Ouvrir', 'stop' => 'Arrêter', 'close' => 'Fermer'] as $id => $label) {
            $actions[] = new DashboardAction(
                SSRollerShutterPlugin::ID,
                new ActionDefinition($id, $label),
                fn () => match ($id) {
                    'open' => ['value' => 0],
                    'close' => ['value' => 100],
                    'stop' => [],
                },
                fn () => SSRollerShutter::findOrFail($this->sensor->id)->{$id}(),
            );
        }
        $actions[] = new DashboardAction(
            SSRollerShutterPlugin::ID,
            new ActionDefinition('position', 'Fermeture', [
                'value' => new ActionParameter(ParameterType::Integer, min: 0, max: 100),
            ]),
            fn ($input) => ['value' => $input['value']],
            fn ($input) => SSRollerShutter::findOrFail($this->sensor->id)->setValue($input['value']),
        );

        return $actions;
    }
}
