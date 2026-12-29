<?php

namespace App\Plugins;

use LaraHome\Contracts\Plugins\PluginInterface;
use LaraHome\Contracts\Plugins\ProvidesMqttSubscriptions;
use LaraHome\Contracts\Plugins\ProvidesMessageDescriptions;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use App\Plugin;
use Composer\InstalledVersions;
use LogicException;
use OutOfBoundsException;

final class PluginManager
{
    /** @var array<string, PluginInterface> */
    private array $plugins = [];

    public function __construct(PluginInterface ...$plugins)
    {
        foreach ($plugins as $plugin) {
            $id = $plugin->definition()->id;
            if (isset($this->plugins[$id]) || str_contains($id, ':')) {
                throw new LogicException("Duplicate or invalid plugin ID: $id");
            }
            $this->plugins[$id] = $plugin;
        }
    }

    /** @return array<string, PluginInterface> */
    public function all(): array
    {
        return $this->plugins;
    }

    public function deviceOptions(): array
    {
        $options = [];
        foreach (Plugin::where('enable', true)->pluck('composer_name') as $id) {
            $plugin = $this->plugins[$id] ?? null;
            if (! $plugin) {
                continue;
            }

            $types = $plugin->devices();
            $labels = [];
            if (count($types) > 1 && $plugin instanceof ProvidesWidgets) {
                foreach ($plugin->widgets() as $widget) {
                    $definition = $widget->definition();
                    $labels[$definition->id] = $definition->name;
                }
            }
            foreach (array_keys($types) as $type) {
                $options[] = [
                    'device_type' => $id.':'.$type,
                    'name' => $plugin->definition()->name.(count($types) > 1 ? ' · '.($labels[$type] ?? $type) : ''),
                ];
            }
        }

        return $options;
    }

    public function discover(): int
    {
        $count = 0;
        foreach ($this->plugins as $package => $plugin) {
            if (! InstalledVersions::isInstalled($package) || (! $plugin->devices() && ! ($plugin instanceof ProvidesMqttSubscriptions) && ! ($plugin instanceof ProvidesMessageDescriptions))) {
                continue;
            }

            $row = Plugin::firstOrCreate(['composer_name' => $package], ['enable' => false]);
            $count += (int) $row->wasRecentlyCreated;
        }

        return $count;
    }

    public function get(string $id): PluginInterface
    {
        return $this->plugins[$id] ?? throw new OutOfBoundsException("Unknown plugin: $id");
    }
}
