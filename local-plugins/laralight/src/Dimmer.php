<?php

namespace Tchoblond59\LaraLight;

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
use Tchoblond59\LaraLight\Models\LaraLightConfig;
use Tchoblond59\LaraLight\Models\LaraLight;

final readonly class Dimmer implements HasState, ProvidesActions, LoadsDashboardReadings
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public static function readings(Collection $sensorIds): Collection
    {
        return LaraLightConfig::whereIn('relay_id', $sensorIds)->get()->keyBy('relay_id');
    }

    public function state(): DeviceState
    {
        $config = $this->readings !== null
            ? $this->readings->get($this->sensor->id)
            : LaraLightConfig::firstWhere('relay_id', $this->sensor->id);

        return new DeviceState($this->id(), [
            'level' => is_numeric($config?->state) ? (int) $config->state : null,
            'mode' => $config?->mode,
        ]);
    }

    private function light(): LaraLight
    {
        $light = LaraLight::findOrFail($this->sensor->id);
        abort_unless($light->config, 409, 'Configuration manquante');

        return $light;
    }

    public function actions(): array
    {
        return [
            new DashboardAction(
                LaraLightPlugin::ID,
                new ActionDefinition('level', 'Luminosité', [
                    'value' => new ActionParameter(ParameterType::Integer, min: 0, max: 100),
                ]),
                fn ($input) => ['value' => $input['value']],
                fn ($input) => $this->light()->setLevel($input['value']),
            ),
            new DashboardAction(
                LaraLightPlugin::ID,
                new ActionDefinition('mode', 'Mode', ['mode' => new ActionParameter(ParameterType::Text)]),
                fn ($input) => ['mode' => $input['mode']],
                function ($input) {
                    $config = $this->light()->config;
                    $config->mode = $input['mode'];
                    $config->saveOrFail();

                    return \LaraHome\Contracts\Enums\CommandStatus::Confirmed;
                },
                ['mode' => ['auto', 'manual', 'time']],
            ),
        ];
    }
}
