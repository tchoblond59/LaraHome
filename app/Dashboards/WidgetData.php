<?php

namespace App\Dashboards;

use App\Devices\DeviceRegistry;
use App\Devices\DeviceActions;
use App\Plugin;
use Illuminate\Support\Facades\Route;
use LaraHome\Contracts\Devices\HasState;
use App\Sensor;
use App\SensorState;
use App\Widget;
use Illuminate\Support\Collection;
use Tchoblond59\LaraLight\Models\LaraLightConfig;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use Tchoblond59\SSRollerShutter\Models\RollerShutterConfig;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;

final class WidgetData
{
    private const READING_TYPES = ['temperature' => 0, 'motion' => 16];

    public function __construct(private DeviceRegistry $devices) {}

    public function kind(?Sensor $sensor): string
    {
        if (!$sensor) {
            return 'unknown';
        }
        try {
            $widget = $this->devices->widget($sensor->classname);
            if ($widget) {
                return $widget->id;
            }

            return match ($this->devices->type($sensor->classname)) {
                'tchoblond59/laralight:light' => 'light',
                'tchoblond59/ssrollershutter:shutter' => 'shutter',
                'ugowarembourg/compteurcycle:counter' => 'counter',
                'tchoblond59/sstemp:temperature' => 'temperature',
                'tchoblond59/ssmotionsensor:motion' => 'motion',
                'tchoblond59/sscompteur:meter' => 'meter',
                default => 'unknown',
            };
        } catch (\OutOfBoundsException) {
            return 'unknown';
        }
    }

    public function collect(Collection $widgets): Collection
    {
        $groups = $widgets->groupBy(fn (Widget $w) => $this->kind($w->sensor));
        $ids = fn ($type) => $groups->get($type, collect())->pluck('sensor_id');
        $lights = $ids('light')->isEmpty() ? collect() : LaraLightConfig::whereIn('relay_id', $ids('light'))->get()->keyBy('relay_id');
        $shutters = $ids('shutter')->isEmpty() ? collect() : RollerShutterConfig::whereIn('sensor_id', $ids('shutter'))->get()->keyBy('sensor_id');
        $doors = $ids('counter')->isEmpty() ? collect() : CompteurCycleConfig::with('compteurCycleState')
            ->whereIn('sensor_id', $ids('counter'))->get()->keyBy('sensor_id');

        $native = $widgets->filter(fn (Widget $w) => $w->sensor && $this->devices->supports($w->sensor->classname)
            && $this->devices->widget($w->sensor->classname));
        $disabled = $native->isEmpty() ? [] : Plugin::where('enable', false)->pluck('composer_name')->all();
        $nodes = $groups->toBase()->only(array_keys(self::READING_TYPES))->collapse()
            ->concat($native)->pluck('sensor.node_address')->unique();
        $states = $nodes->isEmpty() ? collect() : SensorState::where('command', 1)->whereIn('node_address', $nodes)
            ->get()->keyBy(fn (SensorState $state) => SensorState::lookupKey($state->node_address, $state->sensor_address, $state->type));

        return $widgets->map(function (Widget $w, $index) use ($lights, $shutters, $doors, $states, $native, $disabled) {
            $id = $w->sensor_id;
            $kind = $this->kind($w->sensor);
            $state = $native->has($index) ? $this->nativeWidget($w, $states, $disabled) : match ($kind) {
                'light' => [
                    'value' => $lights->get($id)?->state,
                    'mode' => $lights->get($id)?->mode,
                    'settings' => "/LaraLight/widget/$w->id",
                ],
                'shutter' => [
                    'value' => $shutters->get($id)?->percent,
                    'settings' => "/SSRollerShutter/config/$w->id",
                ],
                'counter' => [
                    'value' => $doors->get($id)?->nb_cycles,
                    'description' => $doors->get($id)?->compteurCycleState?->name,
                    'settings' => $doors->has($id) ? '/widget/infos/'.$doors[$id]->id.'?view=1' : null,
                ],
                'meter' => ['settings' => "/widget/SSCompteur/$w->id", 'value' => SSCompteurHistory::where('sensor_id', $id)
                    ->where('created_at', '>=', now()->startOfMonth())->sum('kwh')],
                'temperature', 'motion' => $this->reading($w, $kind, $states),
                default => [],
            };

            return [
                'id' => $w->id, 'name' => $w->name, 'kind' => $kind, 'sensorId' => $id,
                'width' => (int) $w->width, 'height' => (int) $w->height,
                'icon' => $w->icon, 'color' => $w->color,
                'value' => is_numeric($state['value'] ?? null) ? (float) $state['value'] : null,
            ] + $state;
        })->values();
    }

    private function nativeWidget(Widget $widget, Collection $states, array $disabled): array
    {
        $sensor = $widget->sensor;
        $type = $this->devices->type($sensor->classname);
        $definition = $this->devices->widget($type);
        $device = $this->devices->resolve($sensor, $states);
        $state = $device instanceof HasState ? $device->state() : null;
        $enabled = ! in_array(explode(':', $type)[0], $disabled, true);
        $settings = 'settings.'.$type;
        $on = $state?->state['on'] ?? null;

        return [
            'component' => $definition->component,
            'label' => $definition->name,
            'value' => $on === null ? null : (int) $on,
            'description' => $state?->lastSeen?->format('d/m/Y H:i'),
            'actions' => $enabled ? array_values(array_map(fn ($action) => $action->definition(), DeviceActions::forDevice($device))) : [],
            'settings' => $enabled && $widget->id && Route::has($settings) ? route($settings, ['id' => $widget->id], false) : null,
        ];
    }

    private function reading(Widget $widget, string $kind, Collection $states): array
    {
        $sensor = $widget->sensor;
        $state = $states->get(SensorState::lookupKey($sensor->node_address, $sensor->sensor_address, self::READING_TYPES[$kind]));

        return [
            'value' => $state?->value,
            'description' => $state?->received_at?->format('d/m/Y H:i'),
            'settings' => match ($kind) {
                'temperature' => "/widget/SSTemp/$widget->sensor_id",
                'motion' => "/widget/ssmotion/infos/$widget->id",
            },
        ];
    }
}
