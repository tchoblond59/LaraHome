<?php

namespace Tchoblond59\SSRollerShutter\Controllers;

use App\Command;
use App\Http\Controllers\Controller;
use App\Message;
use App\MSCommand;
use App\Sensor;
use App\SensorFactory;
use App\Widget;
use Illuminate\Http\Request;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;

class SSRollerShutterController extends Controller
{
    public function show(int $id)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        abort_unless(\App\Plugin::isEnabled(\Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::ID), 403);
        $sensor = $widget->sensor;
        $devices = app(\App\Devices\DeviceRegistry::class);
        abort_unless($devices->supports($sensor->classname)
            && $devices->type($sensor->classname) === \Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE, 404);

        return \Inertia\Inertia::render('DeviceSettings', $this->shutter($sensor) + [
            'kind' => 'shutter',
            'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
        ]);
    }

    private function shutter(Sensor $sensor): array
    {
        $states = \App\SensorState::where('node_address', $sensor->node_address)->where('command', 1)
            ->where(fn ($query) => $query->where(['sensor_address' => 6, 'type' => 17])
                ->orWhere(['sensor_address' => 3, 'type' => 0]))
            ->pluck('value', 'type');

        return ['power' => $states->get(17), 'temperature' => $states->get(0)];
    }

    public function open(Request $request)
    {
        $this->validate($request, [
            'widget' => 'required|exists:widgets,id',
            'sensor' => 'required|exists:sensors,id',
        ]);
        $sensor = Sensor::find($request->sensor);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->open();
        return json_encode('ok');
    }

    public function close(Request $request)
    {
        $this->validate($request, [
            'widget' => 'required|exists:widgets,id',
            'sensor' => 'required|exists:sensors,id',
        ]);
        $sensor = Sensor::find($request->sensor);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->close();
        return json_encode('ok');
    }

    public function stop(Request $request)
    {
        $this->validate($request, [
            'widget' => 'required|exists:widgets,id',
            'sensor' => 'required|exists:sensors,id',
        ]);
        $sensor = Sensor::find($request->sensor);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->stop();
        return json_encode('ok');
    }

    public function calibrate($id)
    {
        $sensor = Sensor::find($id);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->calibrate();
        return redirect()->back();
    }

    public function setPercent($id, Request $request)
    {
        $this->validate($request, [
            'percent' => 'required|numeric|min:0|max:100',
        ]);
        $sensor = Sensor::find($id);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->setValue($request->percent);
        return json_encode('ok');
    }

    public function endStop($id)
    {
        $sensor = Sensor::find($id);
        $roller_shutter = SensorFactory::create($sensor->classname, $sensor->id);
        $roller_shutter->endStop();
        return redirect()->back();
    }

    public function addCommande($id, Request $request)
    {
        $this->validate($request, [
            'nom' => 'required',
            'commande' => 'required|in:29,30',
        ]);
        $sensor = Sensor::findOrFail($id);
        $commande = new MSCommand();
        $commande->name = $request->nom;
        $commande->sensor_id = $sensor->id;
        $commande->command = 1;//SET
        $commande->ack = 1;
        $commande->type = $request->commande;//29 V_UP | 30 V_DOWN
        $commande->payload = 0;
        $commande->save();

        $command = new Command();
        $command->name = $commande->name;
        $command->commandable_id = $commande->id;
        $command->commandable_type = 'App\MSCommand';
        $command->save();

        return redirect()->back();
    }
}
