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

final class WidgetData
{

    public function __construct(private DeviceRegistry $devices) {}

    public function kind(?Sensor $sensor): string
    {
        if (!$sensor) {
            return 'unknown';
        }
        try {
            return $this->devices->widget($sensor->device_type)?->id ?? 'unknown';
        } catch (\OutOfBoundsException) {
            return 'unknown';
        }
    }

    public function collect(Collection $widgets): Collection
    {
        $native = $widgets->filter(fn (Widget $w) => $w->sensor && $this->devices->supports($w->sensor->device_type)
            && $this->devices->widget($w->sensor->device_type));
        $disabled = $native->isEmpty() ? [] : Plugin::where('enable', false)->pluck('composer_name')->all();
        $sources = $native->toBase()->groupBy(fn (Widget $w) => $this->devices->readingsLoader($w->sensor->device_type) ?? 'mqtt');
        $snapshots = [];
        foreach ($sources->except('mqtt') as $loader => $widgetsOfType) {
            $snapshots[$loader] = collect($loader::readings($widgetsOfType->pluck('sensor_id')->unique()->values()->all()));
        }
        $nodes = $sources->get('mqtt', collect())->pluck('sensor.node_address')->unique();
        $snapshots['mqtt'] = $nodes->isEmpty() ? collect() : SensorState::where('command', 1)->whereIn('node_address', $nodes)
            ->get()->keyBy(fn (SensorState $state) => SensorState::lookupKey($state->node_address, $state->sensor_address, $state->type));

        return $widgets->map(function (Widget $w, $index) use ($snapshots, $native, $disabled) {
            $id = $w->sensor_id;
            $kind = $this->kind($w->sensor);
            $state = $native->has($index) ? $this->nativeWidget($w, $snapshots, $disabled) : [];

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
        $type = $this->devices->type($sensor->device_type);
        $definition = $this->devices->widget($type);
        $loader = $this->devices->readingsLoader($type) ?? 'mqtt';
        $device = $this->devices->resolve($sensor, $snapshots[$loader]);
        $state = $device instanceof HasState ? $device->state() : null;
        $enabled = ! in_array(explode(':', $type)[0], $disabled, true);
        $settings = $this->devices->settingsRoute($type);
        $values = $state?->state ?? [];
        $value = match ($definition->component) {
            'energy' => $values['kwh'] ?? null,
            'cycles' => $values['cycles'] ?? null,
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
            'description' => $values['description'] ?? $state?->lastSeen?->format('d/m/Y H:i'),
            'actions' => $enabled ? array_values(array_map(fn ($action) => $action->definition(), DeviceActions::forDevice($device))) : [],
            'settings' => $enabled && $widget->id && $settings && Route::has($settings) ? route($settings, ['id' => $widget->id], false) : null,
        ];
    }
}
