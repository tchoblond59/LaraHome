<?php

namespace App\Plugins;

use LaraHome\Contracts\Plugins\PluginInterface;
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

    public function discover(): int
    {
        $count = 0;
        foreach ($this->plugins as $package => $plugin) {
            if (! InstalledVersions::isInstalled($package) || ! $plugin->devices()) {
                continue;
            }

            $path = InstalledVersions::getInstallPath($package);
            $metadata = json_decode(file_get_contents($path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
            $definition = $plugin->definition();
            $row = Plugin::firstOrCreate(['composer_name' => $package], [
                'name' => $definition->name,
                'description' => $definition->description ?: ($metadata['description'] ?? $definition->name),
                'provider' => $metadata['extra']['laravel']['providers'][0] ?? '',
                'widget_class_name' => $plugin instanceof LegacyPlugin ? $plugin->model : $package.':'.array_key_first($plugin->devices()),
                'url' => $metadata['homepage'] ?? '',
                'enable' => false,
            ]);
            $count += (int) $row->wasRecentlyCreated;
        }

        return $count;
    }

    public function get(string $id): PluginInterface
    {
        return $this->plugins[$id] ?? throw new OutOfBoundsException("Unknown plugin: $id");
    }
}
