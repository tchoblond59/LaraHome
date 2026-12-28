<?php

namespace App\Http\Controllers;

use App\Devices\DeviceRegistry;
use App\MSCommand;
use App\ScheduledMSCommands;
use App\SensorFactory;
use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Sensor;
use DB;
use Auth;
class SensorController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['triggerShortcut']);
    }
    public function create()
    {
        $this->authorize('create', Sensor::class);
        $plugins = Sensor::getSensorsName();
        return Inertia::render('Management', ['section' => 'sensors', 'action' => 'add', 'plugins' => $plugins]);
    }

    public function store(Request $request, DeviceRegistry $devices)
    {
        $this->authorize('create', Sensor::class);
        $validated = $this->validate($request, ['name' => 'required',
            'node_address' => 'required',
            'sensor_address' => 'required',
            'classname' => ['bail', 'required', 'string', function ($attribute, $value, $fail) use ($devices) {
                if (!$devices->supports($value) || ! \App\Plugin::isEnabled(explode(':', $devices->type($value))[0])) {
                    $fail('Unknown sensor plugin.');
                }
            }],
        ]);
        if ($devices->widget($validated['classname'])) {
            $validated['classname'] = $devices->type($validated['classname']);
        }
        Sensor::create($validated);
        return redirect()->back();
    }

    public function triggerShortcut($random)
    {
        abort_if(config('plugins.preview'), 403);
        $command = MSCommand::where('url', '=', $random)->first();
        if($command!=null)
        {
            $command->send();
        }
        return ('ok');
    }

    public function index()
    {
        $this->authorize('index', Sensor::class);
        $sensors = Sensor::orderBy('node_address')->get();
        return Inertia::render('Management', ['section' => 'sensors', 'action' => 'index', 'sensors' => $sensors]);
    }

    public function update($id)
    {
        $sensor= Sensor::findOrFail($id);
        $this->authorize('update', $sensor);
        return Inertia::render('Management', ['section' => 'sensors', 'action' => 'update', 'sensor' => $sensor]);
    }

    public function upgrade($id, Request $request)
    {
        $this->validate($request, ['name' => 'required',
            'node_address' => 'required|numeric',
            'sensor_address' => 'required|numeric']);
        $sensor = Sensor::findOrFail($id);

        $this->authorize('update', $sensor);

        $sensor->name = $request->name;
        $sensor->node_address = $request->node_address;
        $sensor->sensor_address = $request->sensor_address;
        $sensor->save();
        return redirect()->back();
    }

    public function delete($id)
    {
        $sensor = Sensor::findOrFail($id);
        $this->authorize('delete', $sensor);
        $plugin = SensorFactory::create($sensor->classname, $sensor->id);
        $ms_commands = MSCommand::where('sensor_id', '=', $id)->get();
        foreach ($ms_commands as $command)
        {
            //$command->scheduledMSCommands->delete();
            DB::table('scheduled_mscommands')->where('mscommands_id', '=', $command->id)->delete();//Okay this is shit but... It works
        }
        DB::table('mscommands')->where('sensor_id', '=', $id)->delete();
        Widget::where('sensor_id', '=', $id)->delete();
        $plugin->onDelete();
        $sensor->destroy($sensor->id);
        return redirect()->back();


    }
}
