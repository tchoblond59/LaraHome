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
use App\Devices\DeviceActions;
use LaraHome\Contracts\Enums\CommandStatus;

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
        abort_if($kind === 'unknown', 422);
        $type = $devices->type($row->sensor->classname);
        abort_unless(Plugin::isEnabled(explode(':', $type)[0]), 403);
        if ($definition = $devices->widget($type)) {
            $request->validate(['action' => ['required', 'string']]);
            $parameters = $request->except(['action', '_token']);
            $action = DeviceActions::validated($devices->resolve($row->sensor), $request->input('action'), $parameters);
            if (config('plugins.preview')) {
                abort_unless($definition->component === 'switch' && in_array($action->definition()->id, ['on', 'off'], true), 422);
                $effects = [['kind' => $kind, 'sensor' => $row->sensor_id, 'value' => $action->definition()->id === 'on' ? 1 : 0]];
                $this->live->simulation($id, $effects);

                return response()->json(['status' => 'simulated', 'effects' => $effects]);
            }
            $result = $action->execute($parameters);
            $this->live->refresh($id);

            return response()->json(['status' => $result->status->value, 'commandId' => $result->id], match ($result->status) {
                CommandStatus::Failed => 502,
                CommandStatus::Timeout => 504,
                default => 200,
            });
        }

        $allowed = match ($kind) {
            'light' => ['level', 'mode'],
            'shutter' => ['open', 'close', 'stop', 'position'],
            default => [],
        };
        $input = $request->validate([
            'action' => ['required', 'string', Rule::in($allowed)],
            'value' => ['required_if:action,level,position', 'integer', 'between:0,100'],
            'mode' => ['required_if:action,mode', 'in:auto,manual,time'],
        ]);
        if (config('plugins.preview')) {
            $effect = ['kind' => $kind, 'sensor' => $row->sensor_id];
            $effect += match ($input['action']) {
                'mode' => ['mode' => $input['mode']],
                'close' => ['value' => 100],
                'open' => ['value' => 0],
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
