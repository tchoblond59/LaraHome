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
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;

final class WidgetData
{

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
                'ugowarembourg/compteurcycle:counter' => 'counter',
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
        $doors = $ids('counter')->isEmpty() ? collect() : CompteurCycleConfig::with('compteurCycleState')
            ->whereIn('sensor_id', $ids('counter'))->get()->keyBy('sensor_id');

        $native = $widgets->filter(fn (Widget $w) => $w->sensor && $this->devices->supports($w->sensor->classname)
            && $this->devices->widget($w->sensor->classname));
        $disabled = $native->isEmpty() ? [] : Plugin::where('enable', false)->pluck('composer_name')->all();
        $sources = $native->toBase()->groupBy(fn (Widget $w) => $this->devices->readingsLoader($w->sensor->classname) ?? 'mqtt');
        $snapshots = [];
        foreach ($sources->except('mqtt') as $loader => $widgetsOfType) {
            $snapshots[$loader] = $loader::readings($widgetsOfType->pluck('sensor_id')->unique());
        }
        $nodes = $sources->get('mqtt', collect())->pluck('sensor.node_address')->unique();
        $snapshots['mqtt'] = $nodes->isEmpty() ? collect() : SensorState::where('command', 1)->whereIn('node_address', $nodes)
            ->get()->keyBy(fn (SensorState $state) => SensorState::lookupKey($state->node_address, $state->sensor_address, $state->type));

        return $widgets->map(function (Widget $w, $index) use ($doors, $snapshots, $native, $disabled) {
            $id = $w->sensor_id;
            $kind = $this->kind($w->sensor);
            $state = $native->has($index) ? $this->nativeWidget($w, $snapshots, $disabled) : match ($kind) {
                'counter' => [
                    'value' => $doors->get($id)?->nb_cycles,
                    'description' => $doors->get($id)?->compteurCycleState?->name,
                    'settings' => $doors->has($id) ? '/widget/infos/'.$doors[$id]->id.'?view=1' : null,
                ],
                'meter' => ['settings' => "/widget/SSCompteur/$w->id", 'value' => SSCompteurHistory::where('sensor_id', $id)
                    ->where('created_at', '>=', now()->startOfMonth())->sum('kwh')],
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

    private function nativeWidget(Widget $widget, array $snapshots, array $disabled): array
    {
        $sensor = $widget->sensor;
        $type = $this->devices->type($sensor->classname);
        $definition = $this->devices->widget($type);
        $loader = $this->devices->readingsLoader($type) ?? 'mqtt';
        $device = $this->devices->resolve($sensor, $snapshots[$loader]);
        $state = $device instanceof HasState ? $device->state() : null;
        $enabled = ! in_array(explode(':', $type)[0], $disabled, true);
        $settings = 'settings.'.$type;
        $values = $state?->state ?? [];
        $value = match ($definition->component) {
            'dimmer' => $values['level'] ?? null,
            'shutter' => $values['position'] ?? null,
            'switch' => $values['on'] ?? null,
            'presence' => $values['detected'] ?? null,
            'thermometer' => $values['temperature'] ?? null,
            default => null,
        };

        return [
            'component' => $definition->component,
            'label' => $definition->name,
            'value' => is_bool($value) ? (int) $value : $value,
            'mode' => $values['mode'] ?? null,
            'humidity' => $values['humidity'] ?? null,
            'description' => $state?->lastSeen?->format('d/m/Y H:i'),
            'actions' => $enabled ? array_values(array_map(fn ($action) => $action->definition(), DeviceActions::forDevice($device))) : [],
            'settings' => $enabled && $widget->id && Route::has($settings) ? route($settings, ['id' => $widget->id], false) : null,
        ];
    }
}
