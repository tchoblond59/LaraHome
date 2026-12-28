<?php

namespace App\Http\Controllers;

use App\Devices\DeviceRegistry;
use App\MSCommand;
use App\ScheduledMSCommands;
use App\Plugins\PluginManager;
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
    public function create(PluginManager $manager)
    {
        $this->authorize('create', Sensor::class);
        $plugins = $manager->deviceOptions();
        return Inertia::render('Management', ['section' => 'sensors', 'action' => 'add', 'plugins' => $plugins]);
    }

    public function store(Request $request, DeviceRegistry $devices)
    {
        $this->authorize('create', Sensor::class);
        $validated = $this->validate($request, ['name' => 'required',
            'node_address' => 'required',
            'sensor_address' => 'required',
            'device_type' => ['bail', 'required', 'string', function ($attribute, $value, $fail) use ($devices) {
                if (!$devices->supports($value) || ! \App\Plugin::isEnabled(explode(':', $devices->type($value))[0])) {
                    $fail('Unknown sensor plugin.');
                }
            }],
        ]);
        DB::transaction(function () use ($validated, $devices) {
            $sensor = Sensor::create($validated);
            $devices->lifecycle($sensor)?->deviceCreated($sensor->device_type, (string) $sensor->id);
        });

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

    public function delete($id, DeviceRegistry $devices)
    {
        DB::transaction(function () use ($id, $devices) {
            $sensor = Sensor::lockForUpdate()->findOrFail($id);
            $this->authorize('delete', $sensor);
            $devices->lifecycle($sensor)?->deviceDeleting($sensor->device_type, (string) $sensor->id);
            DB::table('scheduled_mscommands')->whereIn('mscommands_id',
                MSCommand::where('sensor_id', $id)->select('id'))->delete();
            MSCommand::where('sensor_id', $id)->delete();
            Widget::where('sensor_id', $id)->delete();
            $sensor->delete();
        });

        return back();
    }
}
