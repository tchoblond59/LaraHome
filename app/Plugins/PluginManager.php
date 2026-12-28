<?php

namespace App\Plugins;

use LaraHome\Contracts\Plugins\PluginInterface;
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

    public function get(string $id): PluginInterface
    {
        return $this->plugins[$id] ?? throw new OutOfBoundsException("Unknown plugin: $id");
    }
}
