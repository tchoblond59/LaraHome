<?php

namespace App\Http\Controllers;

use App\Devices\DeviceRegistry;
use App\Plugin;
use App\Plugins\PluginManager;
use App\Plugins\LegacyPlugin;
use LaraHome\Contracts\Plugins\HasLifecycle;
use Composer\InstalledVersions;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PluginController extends Controller
{
    public function index(DeviceRegistry $devices)
    {
        $plugins = Plugin::orderBy('name')->get()->map(fn (Plugin $plugin) => $plugin->only(
            'id', 'name', 'description', 'composer_name', 'enable'
        ) + [
            'installed' => InstalledVersions::isInstalled($plugin->composer_name),
            'supported' => $devices->supports($plugin->widget_class_name),
        ]);

        return Inertia::render('Plugins', compact('plugins'));
    }

    public function discover(PluginManager $plugins)
    {
        $count = $plugins->discover();

        return redirect('/plugins')->with('status', "Nouveaux plugins détectés · $count");
    }

    public function enable(Request $request, DeviceRegistry $devices)
    {
        return $this->toggle($request, $devices, true);
    }

    public function disable(Request $request, DeviceRegistry $devices)
    {
        return $this->toggle($request, $devices, false);
    }

    private function toggle(Request $request, DeviceRegistry $devices, bool $enabled)
    {
        $input = $request->validate(['plugin' => 'required|integer|exists:plugins,id']);
        $plugin = Plugin::findOrFail($input['plugin']);
        abort_unless(InstalledVersions::isInstalled($plugin->composer_name)
            && $devices->supports($plugin->widget_class_name), 422);

        if ((bool) $plugin->enable !== $enabled) {
            $implementation = app(PluginManager::class)->get($plugin->composer_name);
            if ($implementation instanceof LegacyPlugin) {
                $model = $devices->legacyModel($plugin->widget_class_name);
                $enabled ? $model->onEnable() : $model->onDisable();
            } elseif ($implementation instanceof HasLifecycle) {
                $enabled ? $implementation->onEnable() : $implementation->onDisable();
            }
            $plugin->enable = $enabled;
            $plugin->save();
        }

        return back();
    }

    public function export()
    {
        return response()->json(Plugin::export());
    }
}
