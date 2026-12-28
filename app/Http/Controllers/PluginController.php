<?php

namespace App\Http\Controllers;

use App\Plugin;
use App\Plugins\PluginManager;
use Composer\InstalledVersions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use LaraHome\Contracts\Plugins\HasLifecycle;

class PluginController extends Controller
{
    public function __construct(private readonly PluginManager $plugins) {}

    private function catalog()
    {
        $installed = $this->plugins->all();

        return Plugin::all()->map(function (Plugin $row) use ($installed) {
            $id = $row->composer_name;
            $plugin = $installed[$id] ?? null;
            $definition = $plugin?->definition();

            return $row->only('id', 'composer_name', 'enable') + [
                'name' => $definition?->name ?? $id,
                'description' => $definition?->description ?? '',
                'installed' => InstalledVersions::isInstalled($id),
                'supported' => $plugin !== null,
                'types' => array_keys($plugin?->devices() ?? []),
            ];
        })->sortBy('name')->values();
    }

    public function index()
    {
        return Inertia::render('Plugins', ['plugins' => $this->catalog()]);
    }

    public function discover()
    {
        $count = $this->plugins->discover();

        return redirect('/plugins')->with('status', "Nouveaux plugins détectés · $count");
    }

    public function enable(Request $request)
    {
        return $this->toggle($request, true);
    }

    public function disable(Request $request)
    {
        return $this->toggle($request, false);
    }

    private function toggle(Request $request, bool $enabled)
    {
        $input = $request->validate(['plugin' => 'required|integer|exists:plugins,id']);
        $plugin = Plugin::findOrFail($input['plugin']);
        abort_unless(InstalledVersions::isInstalled($plugin->composer_name)
            && isset($this->plugins->all()[$plugin->composer_name]), 422);

        if ($plugin->enable !== $enabled) {
            $implementation = $this->plugins->get($plugin->composer_name);
            if ($implementation instanceof HasLifecycle) {
                $enabled ? $implementation->onEnable() : $implementation->onDisable();
            }
            $plugin->enable = $enabled;
            $plugin->saveOrFail();
        }

        return back();
    }

    public function export()
    {
        return response()->json($this->catalog());
    }
}
