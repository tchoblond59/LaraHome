<?php

namespace Tchoblond59\SSMotionSensor\Controllers;

use App\Devices\DeviceRegistry;
use App\Http\Controllers\Controller;
use App\Message;
use App\Plugin;
use App\Widget;
use Inertia\Inertia;
use Tchoblond59\SSMotionSensor\SSMotionSensorPlugin;

final class MotionController extends Controller
{
    public function __invoke(int $id, DeviceRegistry $devices)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        abort_unless(Plugin::isEnabled(SSMotionSensorPlugin::ID), 403);
        $sensor = $widget->sensor;
        abort_unless($devices->supports($sensor->classname)
            && $devices->type($sensor->classname) === SSMotionSensorPlugin::TYPE, 404);

        return Inertia::render('DeviceSettings', [
            'kind' => 'motion',
            'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
            'history' => Message::where('node_address', $sensor->node_address)
                ->where('sensor_address', $sensor->sensor_address)->where('command', 1)
                ->where('type', 16)->where('value', '1')->where('created_at', '>=', now()->subWeek())
                ->selectRaw('DATE(created_at) as day, count(*) as total')
                ->groupBy('day')->orderByDesc('day')->get(),
        ]);
    }
}
