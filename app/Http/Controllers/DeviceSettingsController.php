<?php

namespace App\Http\Controllers;

use App\Dashboards\WidgetData;
use App\Devices\CycleCounter;
use App\Message;
use App\Sensor;
use App\SensorState;
use App\Widget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Tchoblond59\LaraLight\Models\LaraLightConfig;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use Tchoblond59\SSRelay\Models\SSRelayConfig;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tchoblond59\SSTemp\Models\SSTempConfig;
use Tchoblond59\SSTemp\Models\SSTempEmail;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleErreur;

final class DeviceSettingsController extends Controller
{
    public function show(Request $request, int $id, WidgetData $data)
    {
        $query = Widget::with(['sensor', 'dashboard']);
        if ($request->is('widget/infos/*') || $request->is('widget/SSTemp/*')) {
            $sensorId = $request->is('widget/infos/*') ? CompteurCycleConfig::findOrFail($id)->sensor_id : $id;
            $widget = $query->where('sensor_id', $sensorId)->get()
                ->first(fn ($w) => $request->user()->can('show', $w->dashboard));
            abort_unless($widget, 403);
        } else {
            $widget = $query->findOrFail($id);
            $this->authorize('show', $widget->dashboard);
        }

        $sensor = $widget->sensor;
        $kind = $data->kind($sensor);
        abort_if($kind === 'unknown', 404);
        $readings = Message::where('node_address', $sensor->node_address)
            ->where('sensor_address', $sensor->sensor_address)->where('command', 1);
        $props = match ($kind) {
            'light' => $this->light($sensor),
            'shutter' => $this->shutter($sensor),
            'relay' => [
                'config' => SSRelayConfig::firstWhere('sensor_id', $sensor->id),
                'history' => $readings->latest()->limit(10)->get(['created_at', 'value']),
                'canConfigure' => $request->user()->hasRole('tech') || $request->user()->can('update sensor'),
            ],
            'temperature' => $this->temperature($sensor),
            'motion' => ['history' => $readings->where('type', 16)->where('value', 1)
                ->where('created_at', '>=', now()->subWeek())->selectRaw('DATE(created_at) as day, count(*) as total')
                ->groupBy('day')->orderByDesc('day')->get()],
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

    private function shutter(Sensor $sensor): array
    {
        $states = SensorState::where('node_address', $sensor->node_address)->where('command', 1)
            ->where(fn ($query) => $query->where(['sensor_address' => 6, 'type' => 17])
                ->orWhere(['sensor_address' => 3, 'type' => 0]))
            ->pluck('value', 'type');

        return ['power' => $states->get(17), 'temperature' => $states->get(0)];
    }

    private function light(Sensor $sensor): array
    {
        $config = LaraLightConfig::firstWhere('relay_id', $sensor->id);

        return [
            'config' => $config,
            'sensors' => Sensor::orderBy('name')->get(['id', 'name']),
            'periods' => DB::table('ll_periods_levels')->get(['id', 'from', 'to', 'light_level']),
            'assigned' => $config ? DB::table('ll_periods_configs')->where('configuration_id', $config->id)
                ->pluck('ll_periods_levels_id') : [],
        ];
    }

    private function temperature(Sensor $sensor): array
    {
        $config = SSTempConfig::firstWhere('sensor_id', $sensor->id);

        return [
            'config' => $config,
            'mails' => $config ? SSTempEmail::where('sstemp_config_id', $config->id)->get(['id', 'email']) : [],
            'history' => SSTemp::findOrFail($sensor->id)->getTempStats(),
        ];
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
