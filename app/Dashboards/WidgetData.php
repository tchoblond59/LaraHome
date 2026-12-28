<?php

namespace App\Dashboards;

use App\Devices\DeviceRegistry;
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
    private const READING_TYPES = ['relay' => 2, 'temperature' => 0, 'motion' => 16];

    public function __construct(private DeviceRegistry $devices) {}

    public function kind(?Sensor $sensor): string
    {
        if (!$sensor) {
            return 'unknown';
        }
        try {
            return match ($this->devices->type($sensor->classname)) {
                'tchoblond59/laralight:light' => 'light',
                'tchoblond59/ssrollershutter:shutter' => 'shutter',
                'ugowarembourg/compteurcycle:counter' => 'counter',
                'tchoblond59/ssrelay:relay' => 'relay',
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

        $nodes = $groups->toBase()->only(array_keys(self::READING_TYPES))->collapse()->pluck('sensor.node_address')->unique();
        $states = $nodes->isEmpty() ? collect() : SensorState::where('command', 1)->whereIn('node_address', $nodes)
            ->whereIn('type', array_values(self::READING_TYPES))->get()
            ->keyBy(fn (SensorState $state) => SensorState::lookupKey($state->node_address, $state->sensor_address, $state->type));

        return $widgets->map(function (Widget $w) use ($lights, $shutters, $doors, $states) {
            $id = $w->sensor_id;
            $kind = $this->kind($w->sensor);
            $state = match ($kind) {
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
                'relay', 'temperature', 'motion' => $this->reading($w, $kind, $states),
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

    private function reading(Widget $widget, string $kind, Collection $states): array
    {
        $sensor = $widget->sensor;
        $state = $states->get(SensorState::lookupKey($sensor->node_address, $sensor->sensor_address, self::READING_TYPES[$kind]));

        return [
            'value' => $state?->value,
            'description' => $state?->received_at?->format('d/m/Y H:i'),
            'settings' => match ($kind) {
                'relay' => "/widget/SSRelay/$widget->id",
                'temperature' => "/widget/SSTemp/$widget->sensor_id",
                'motion' => "/widget/ssmotion/infos/$widget->id",
            },
        ];
    }
}
