<?php

namespace App\Http\Controllers;

use App\Devices\DeviceRegistry;
use App\Plugin;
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
            'supported' => $devices->supportsLegacyClass($plugin->widget_class_name),
        ]);

        return Inertia::render('Plugins', compact('plugins'));
    }

    public function discover()
    {
        $count = 0;
        foreach (config('plugins.legacy') as $package => [$kind, $model]) {
            if (!InstalledVersions::isInstalled($package)) {
                continue;
            }

            $path = InstalledVersions::getInstallPath($package);
            $metadata = json_decode(file_get_contents($path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
            $plugin = Plugin::firstOrCreate(['composer_name' => $package], [
                'name' => class_basename($model),
                'description' => $metadata['description'] ?? $kind,
                'provider' => $metadata['extra']['laravel']['providers'][0] ?? '',
                'widget_class_name' => $model,
                'url' => $metadata['homepage'] ?? '',
                'enable' => false,
            ]);
            $count += (int) $plugin->wasRecentlyCreated;
        }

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
            && $devices->supportsLegacyClass($plugin->widget_class_name), 422);

        if ((bool) $plugin->enable !== $enabled) {
            $sensor = $devices->legacyModel($plugin->widget_class_name);
            $enabled ? $sensor->onEnable() : $sensor->onDisable();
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
