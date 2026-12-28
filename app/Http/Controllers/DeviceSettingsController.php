<?php

namespace App\Http\Controllers;

use App\Devices\CycleCounter;
use App\Devices\DeviceActions;
use App\Devices\DeviceRegistry;
use App\Plugin;
use App\Plugins\CompteurCycle\CompteurCyclePlugin;
use App\Plugins\CompteurCycle\CycleDevice;
use App\Sensor;
use App\Widget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleErreur;

final class DeviceSettingsController extends Controller
{
    public function __construct(private readonly DeviceRegistry $devices) {}

    private function check(Widget $widget): void
    {
        $this->authorize('show', $widget->dashboard);
        abort_unless(Plugin::isEnabled(CompteurCyclePlugin::ID), 403);
        $name = $widget->sensor->classname;
        abort_unless($this->devices->supports($name) && $this->devices->type($name) === CompteurCyclePlugin::TYPE, 404);
    }

    private function configuration(int $id): array
    {
        $config = CompteurCycleConfig::findOrFail($id);
        $widget = Widget::with(['dashboard', 'sensor'])->where('sensor_id', $config->sensor_id)->get()
            ->first(fn ($w) => request()->user()->can('show', $w->dashboard));
        abort_unless($widget, 403);
        $this->check($widget);

        return [$config, $widget];
    }

    public function legacy(int $id)
    {
        [$config, $widget] = $this->configuration($id);

        return $this->settings($widget, $config);
    }

    public function show(int $id)
    {
        $widget = Widget::with(['dashboard', 'sensor'])->findOrFail($id);
        $this->check($widget);

        return $this->settings($widget, CompteurCycleConfig::firstWhere('sensor_id', $widget->sensor_id));
    }

    private function settings(Widget $widget, ?CompteurCycleConfig $config)
    {
        $device = $this->devices->resolve($widget->sensor, collect([$widget->sensor_id => $config]));

        return Inertia::render('DeviceSettings', [
            'kind' => 'counter', 'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
            'config' => $config,
            'controls' => array_map(fn ($action) => $action->definition(), array_values(DeviceActions::forDevice($device))),
            'failures' => CompteurCycleErreur::where('sensor_id', $widget->sensor_id)->latest()->paginate(20, ['created_at']),
        ]);
    }

    public function initialize(int $id)
    {
        $widget = Widget::with(['dashboard', 'sensor'])->findOrFail($id);
        $this->check($widget);
        DB::transaction(function () use ($widget) {
            Sensor::lockForUpdate()->findOrFail($widget->sensor_id);
            if (! CompteurCycleConfig::where('sensor_id', $widget->sensor_id)->exists()) {
                $config = new CompteurCycleConfig();
                $config->sensor_id = $widget->sensor_id;
                $config->commentaire = $widget->name;
                $config->save();
            }
        });

        return back();
    }

    public function saveCounter(int $id, Request $request)
    {
        abort_if(config('plugins.preview'), 403);
        [$config] = $this->configuration($id);
        $fields = $request->validate([
            'tempsouv' => 'required|integer|min:0|max:2147483647',
            'intervalcycle' => 'required|integer|min:0|max:2147483647',
            'nberreur' => 'required|integer|min:0|max:2147483647',
            'commentaire' => 'required|string|max:191',
        ]);
        $config->temps_ouverture = $fields['tempsouv'];
        $config->interval_cyclage = $fields['intervalcycle'];
        $config->nb_erreurs_max = $fields['nberreur'];
        $config->commentaire = $fields['commentaire'];
        $config->saveOrFail();
        CycleCounter::findOrFail($config->sensor_id)->setRelation('config', $config)->sendConfig();

        return back();
    }

    public function controlCounter(int $id, Request $request)
    {
        abort_if(config('plugins.preview'), 403);
        [$config, $widget] = $this->configuration($id);
        $input = $request->validate(['action' => 'required|in:start,stop,restart,208,209,210']);
        $device = $this->devices->resolve($widget->sensor, collect([$widget->sensor_id => $config]));
        $action = CycleDevice::COMMANDS[$input['action']] ?? $input['action'];
        DeviceActions::validated($device, $action, $request->except(['action', '_token']))->execute();

        return back();
    }
}
