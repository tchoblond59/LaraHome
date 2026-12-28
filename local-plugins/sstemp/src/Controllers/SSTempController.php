<?php

namespace Tchoblond59\SSTemp\Controllers;

use App\Devices\DeviceRegistry;
use App\Http\Controllers\Controller;
use App\Plugin;
use App\Sensor;
use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tchoblond59\SSTemp\Models\SSTempConfig;
use Tchoblond59\SSTemp\Models\SSTempEmail;
use Tchoblond59\SSTemp\SSTempPlugin;

class SSTempController extends Controller
{

    private function checkSensor(Sensor $sensor): void
    {
        abort_unless(Plugin::isEnabled(SSTempPlugin::ID), 403);
        $devices = app(DeviceRegistry::class);
        abort_unless($devices->supports($sensor->classname)
            && $devices->type($sensor->classname) === SSTempPlugin::TYPE, 404);
    }

    public function legacy(int $id, Request $request)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->where('sensor_id', $id)->get()
            ->first(fn ($widget) => $request->user()->can('show', $widget->dashboard));
        abort_unless($widget, 403);

        return $this->settings($widget);
    }

    public function show(int $id)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->findOrFail($id);
        return $this->settings($widget);
    }

    private function settings(Widget $widget)
    {
        $this->authorize('show', $widget->dashboard);
        $this->checkSensor($widget->sensor);

        return Inertia::render('DeviceSettings', $this->temperature($widget->sensor) + [
            'kind' => 'temperature',
            'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
        ]);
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

    public function update($id, Request $request)
    {
        $input = $request->validate([
            'temp_lim' => 'nullable|numeric',
            'mail' => 'nullable|email',
        ]);
        $this->checkSensor(Sensor::findOrFail($id));
        $config = SSTempConfig::firstWhere('sensor_id', $id) ?? new SSTempConfig();
        $config->sensor_id = $id;
        if (isset($input['temp_lim'])) {
            $config->limit = $input['temp_lim'];
        }
        $config->save();
        if (isset($input['mail'])) {
            $email = new SSTempEmail();
            $email->email = $input['mail'];
            $config->emails()->save($email);
        }

        return redirect()->back();
    }

    public function delete($id)
    {
        $mail = SSTempEmail::findOrFail($id);
        $this->checkSensor($mail->config->ssTemp);
        $mail->delete();
        return redirect()->back();
    }
}
