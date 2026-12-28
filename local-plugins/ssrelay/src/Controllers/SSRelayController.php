<?php

namespace Tchoblond59\SSRelay\Controllers;

use App\Command;
use App\Devices\DeviceRegistry;
use App\Http\Controllers\Controller;
use App\Message;
use App\MSCommand;
use App\Plugin;
use App\Sensor;
use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Tchoblond59\SSRelay\Models\SSRelayConfig;
use Tchoblond59\SSRelay\Relay;
use Tchoblond59\SSRelay\SSRelayPlugin;

class SSRelayController extends Controller
{
    public function __construct(private readonly DeviceRegistry $devices)
    {
        $this->middleware('auth');
    }

    private function relay(Sensor $sensor): Relay
    {
        abort_unless(Plugin::isEnabled(SSRelayPlugin::ID), 403);
        abort_unless($this->devices->supports($sensor->classname)
            && $this->devices->type($sensor->classname) === SSRelayPlugin::TYPE, 404);

        return $this->devices->resolve($sensor);
    }

    public function show(int $id, Request $request)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        $sensor = $widget->sensor;
        $this->relay($sensor);

        return Inertia::render('DeviceSettings', [
            'kind' => 'relay',
            'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
            'config' => SSRelayConfig::firstWhere('sensor_id', $sensor->id),
            'history' => Message::where('node_address', $sensor->node_address)
                ->where('sensor_address', $sensor->sensor_address)->where('command', 1)->where('type', 2)
                ->latest()->latest('id')->limit(10)->get(['created_at', 'value']),
            'canConfigure' => $request->user()->hasRole('tech') || $request->user()->can('update sensor'),
        ]);
    }

    public function toggle(Request $request)
    {
        $widget = Widget::with('sensor')->findOrFail($request->integer('id'));
        $relay = $this->relay($widget->sensor);
        $result = $request->has('state') ? $relay->turnOn() : $relay->turnOff();

        return response()->json(['message' => 'Done', 'type' => 'success', 'status' => $result->status->value]);
    }

    public function store($id, Request $request)
    {
        $widget = Widget::findOrFail($id);
        $sensor = Sensor::findOrFail($widget->sensor_id);
        $this->relay($sensor);
        $this->validate($request, [
            'name' => 'required',
            'command' => 'required|in:0,1'
        ]);
        $command = new MSCommand();
        $command->sensor_id = $sensor->id;
        $command->name = $request->name;
        $command->command = 1; //SET
        $command->ack = 1; //Ack
        $command->type = 2;//V_STATUS Binary
        $command->payload = $request->command;
        $command->save();

        /*Nouvelle commande morphable*/
        $commande = new Command();
        $commande->name = $request->name;
        $commande->commandable_type = MSCommand::class;
        $commande->commandable_id = $command->id;
        $commande->enable = true;
        $commande->save();

        return redirect()->back();
    }

    public function upgrade($id, Request $request)
    {
        $this->validate($request, [
            'type' => 'required|in:default,temporisé',
            'delay' => 'required_if:type,temporisé|nullable|integer|min:0',
        ]);
        $sensor = Sensor::findOrFail($id);
        $this->relay($sensor);
        $ssrelay_config = SSRelayConfig::getFromSensor($sensor->id);
        $ssrelay_config->type = $request->type;
        if ($request->type === 'temporisé') {
            $ssrelay_config->delay = (int) $request->delay;
        }
        $ssrelay_config->save();
        return redirect()->back();
    }
}
