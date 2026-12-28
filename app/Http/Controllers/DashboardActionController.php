<?php

namespace App\Http\Controllers;

use App\Dashboard;
use App\Dashboards\DashboardRealtime;
use App\Dashboards\WidgetData;
use App\Devices\DeviceRegistry;
use App\MSCommand;
use App\Plugin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Tchoblond59\LaraLight\Models\LaraLightCommand;
use Tchoblond59\SSRelay\Controllers\SSRelayController;

final class DashboardActionController extends Controller
{
    public function __construct(private readonly DashboardRealtime $live)
    {
        $this->middleware('auth');
    }

    public function widget(int $id, int $widget, Request $request, WidgetData $data, DeviceRegistry $devices)
    {
        $board = Dashboard::findOrFail($id);
        $this->authorize('show', $board);
        $row = $board->widgets()->with('sensor')->findOrFail($widget);
        $kind = $data->kind($row->sensor);
        $allowed = match ($kind) {
            'light' => ['level', 'mode'],
            'shutter' => ['open', 'close', 'stop', 'position'],
            'relay' => ['on', 'off'],
            default => [],
        };
        $input = $request->validate([
            'action' => ['required', 'string', Rule::in($allowed)],
            'value' => ['required_if:action,level,position', 'integer', 'between:0,100'],
            'mode' => ['required_if:action,mode', 'in:auto,manual,time'],
        ]);
        $package = explode(':', $devices->type($row->sensor->classname))[0];
        abort_if(Plugin::where('composer_name', $package)->where('enable', false)->exists(), 403);
        if (config('plugins.preview')) {
            $effect = ['kind' => $kind, 'sensor' => $row->sensor_id];
            $effect += match ($input['action']) {
                'mode' => ['mode' => $input['mode']],
                'on' => ['value' => 1],
                'close' => ['value' => 100],
                'off', 'open' => ['value' => 0],
                'stop' => [],
                default => ['value' => (int) $input['value']],
            };
            $this->live->simulation($id, [$effect]);

            return response()->json(['status' => 'simulated', 'effects' => [$effect]]);
        }

        $sensor = $devices->resolve($row->sensor)->sensor;
        $action = $input['action'];
        if ($kind === 'light') {
            abort_unless($sensor->config, 409, 'Configuration manquante');
            if ($action === 'mode') {
                $sensor->config->mode = $input['mode'];
                $sensor->config->save();
            } else {
                $sensor->setLevel($input['value']);
            }
        } elseif ($kind === 'shutter') {
            match ($action) {
                'open' => $sensor->open(),
                'close' => $sensor->close(),
                'stop' => $sensor->stop(),
                'position' => $sensor->setValue($input['value']),
            };
        } else {
            $params = ['id' => $row->id];
            if ($action === 'on') {
                $params['state'] = 1;
            }
            app(SSRelayController::class)->toggle(new Request($params));
        }

        $this->live->refresh($id);

        return response()->json(['status' => 'sent']);
    }

    public function scene(int $id, int $scene)
    {
        $board = Dashboard::findOrFail($id);
        $this->authorize('show', $board);
        $scenario = $board->scenarioWidgets()->findOrFail($scene)->scenario;
        abort_unless($scenario?->enable, 409);
        if (!config('plugins.preview')) {
            $scenario->play();
            $this->live->refresh($id);

            return response()->json(['status' => 'sent']);
        }

        // Project only known effects on this board. Never execute a command in preview.
        $visible = $board->widgets()->pluck('sensor_id');
        $effects = [];
        $skipped = 0;
        $commands = $scenario->commands()->where('commands.enable', true)
            ->orderByPivot('ordre')->get();
        $byType = $commands->groupBy(fn ($c) => ltrim($c->commandable_type, '\\'));
        $shutters = MSCommand::whereIn('id', $byType->get(MSCommand::class, collect())->pluck('commandable_id'))->get()->keyBy('id');
        $lights = LaraLightCommand::whereIn('id', $byType->get(LaraLightCommand::class, collect())->pluck('commandable_id'))->get()->keyBy('id');
        foreach ($commands as $command) {
            $type = ltrim($command->commandable_type, '\\');
            $key = $command->commandable_id;
            $shutter = $type === MSCommand::class ? $shutters->get($key) : null;
            $light = $type === LaraLightCommand::class ? $lights->get($key) : null;
            if ($shutter && $visible->contains($shutter->sensor_id) && in_array((int) $shutter->type, [29, 30], true)) {
                $effects[] = ['kind' => 'shutter', 'sensor' => $shutter->sensor_id, 'value' => $shutter->type == 29 ? 0 : 100];
            } elseif ($light && in_array($light->type, ['SWITCH_OFF_ALL', 'SWITCH_ON_ALL'], true)) {
                $effects[] = ['kind' => 'light', 'sensor' => null, 'value' => $light->type === 'SWITCH_OFF_ALL' ? 0 : 100];
            } elseif ($light?->type === 'SET_LEVEL' && $visible->contains($light->sensor_id)) {
                $effects[] = ['kind' => 'light', 'sensor' => $light->sensor_id, 'value' => (int) $light->value];
            } else {
                $skipped++;
            }
        }

        $this->live->simulation($id, $effects);

        return response()->json(['status' => 'simulated', 'effects' => $effects, 'skipped' => $skipped]);
    }
}
