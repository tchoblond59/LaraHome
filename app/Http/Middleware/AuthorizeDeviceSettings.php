<?php

namespace App\Http\Middleware;

use App\Widget;
use Closure;
use Illuminate\Http\Request;
use Tchoblond59\SSTemp\Models\SSTempEmail;

final class AuthorizeDeviceSettings
{
    public function handle(Request $request, Closure $next, ?string $type = null)
    {
        $route = $request->route();
        $action = $route->getActionMethod();
        $id = $route->parameter('id');
        if (config('plugins.preview') && in_array($action, [
            'setLevel', 'postConfiguration', 'updateMode', 'toggle', 'calibrate',
            'open', 'close', 'stop', 'setPercent', 'endStop',
        ], true)) {
            abort(403);
        }

        if ($type !== null) {
            abort_unless(\App\Plugin::isEnabled(explode(':', $type)[0]), 403);
        }
        if ($action === 'createPeriod') {
            return $next($request);
        }

        $widgets = Widget::with('dashboard');
        if (in_array($action, ['postConfiguration', 'store', 'toggle', 'setLevel', 'updateMode'], true)) {
            $widget = $widgets->findOrFail($id ?? $request->integer('id'));
            abort_unless($request->user()->can('show', $widget->dashboard), 403);
            $sensor = $widget->sensor_id;
            if ($request->has('sensor_id')) {
                abort_unless($request->integer('sensor_id') === (int) $widget->sensor_id, 403);
            }
        } else {
            $sensor = match ($action) {
                'createConfig', 'assignPeriod' => $request->integer('relay_id'),
                'createCommand', 'open', 'close', 'stop' => $request->integer('sensor'),
                'delete' => SSTempEmail::findOrFail($id)->config->sensor_id,
                default => $id,
            };
            $allowed = $widgets->where('sensor_id', $sensor)->get()
                ->contains(fn ($widget) => $request->user()->can('show', $widget->dashboard));
            abort_unless($allowed, 403);
        }

        if ($type !== null) {
            $name = \App\Sensor::findOrFail($sensor)->device_type;
            $devices = app(\App\Devices\DeviceRegistry::class);
            abort_unless($devices->supports($name) && $devices->type($name) === $type, 404);
        }

        return $next($request);
    }
}
