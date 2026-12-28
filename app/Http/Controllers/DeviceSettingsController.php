<?php

namespace App\Http\Controllers;

use App\Dashboards\WidgetData;
use App\Devices\CycleCounter;
use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleErreur;

final class DeviceSettingsController extends Controller
{
    public function show(Request $request, int $id, WidgetData $data)
    {
        $query = Widget::with(['sensor', 'dashboard']);
        if ($request->is('widget/infos/*')) {
            $sensorId = CompteurCycleConfig::findOrFail($id)->sensor_id;
            $widget = $query->where('sensor_id', $sensorId)->get()
                ->first(fn ($w) => $request->user()->can('show', $w->dashboard));
            abort_unless($widget, 403);
        } else {
            $widget = $query->findOrFail($id);
            $this->authorize('show', $widget->dashboard);
        }

        $sensor = $widget->sensor;
        $kind = $data->kind($sensor);
        abort_if($kind === 'unknown' || app(\App\Devices\DeviceRegistry::class)->widget($sensor->classname), 404);
        $props = match ($kind) {
            'counter' => [
                'config' => CompteurCycleConfig::firstWhere('sensor_id', $sensor->id),
                'failures' => CompteurCycleErreur::where('sensor_id', $sensor->id)->latest()->paginate(20, ['created_at']),
            ],
            'meter' => ['history' => SSCompteurHistory::consoByMonth($sensor->id)],
        };

        return Inertia::render('DeviceSettings', $props + [
            'kind' => $kind, 'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
        ]);
    }

    private function authorizedCounter(int $id): CompteurCycleConfig
    {
        abort_if(config('plugins.preview'), 403);
        $config = CompteurCycleConfig::findOrFail($id);
        $boards = Widget::with('dashboard')->where('sensor_id', $config->sensor_id)->get();
        abort_unless($boards->contains(fn ($widget) => request()->user()->can('show', $widget->dashboard)), 403);

        return $config;
    }

    public function saveCounter(int $id, Request $request)
    {
        $config = $this->authorizedCounter($id);
        $fields = $request->validate([
            'tempsouv' => 'required|numeric',
            'intervalcycle' => 'required|numeric',
            'nberreur' => 'required|numeric',
            'commentaire' => 'required|string',
        ]);
        $config->temps_ouverture = $fields['tempsouv'];
        $config->interval_cyclage = $fields['intervalcycle'];
        $config->nb_erreurs_max = $fields['nberreur'];
        $config->commentaire = $fields['commentaire'];
        $config->save();

        CycleCounter::findOrFail($config->sensor_id)->setRelation('config', $config)->sendConfig();

        return back();
    }

    public function controlCounter(int $id, Request $request)
    {
        $config = $this->authorizedCounter($id);
        $fields = $request->validate(['action' => 'required|in:208,209,210']);
        CycleCounter::findOrFail($config->sensor_id)->sendStart($fields['action']);

        return back();
    }
}
