<?php

namespace App\Devices;

use App\Plugins\LegacyPlugin;
use App\Plugins\PluginManager;
use App\Sensor;
use Illuminate\Contracts\Container\Container;
use LaraHome\Contracts\Devices\DeviceInterface;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Plugins\HasDeviceAliases;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use LaraHome\Contracts\Data\WidgetDefinition;
use LogicException;
use OutOfBoundsException;

final class DeviceRegistry
{
    private array $types = [];
    private array $models = [];
    private array $aliases = [];
    private array $widgets = [];
    private array $legacy = [];

    public function __construct(PluginManager $plugins, private readonly Container $container)
    {
        foreach ($plugins->all() as $id => $plugin) {
            foreach ($plugin->devices() as $type => $class) {
                if (!is_string($type) || trim($type) === '' || str_contains($type, ':')
                    || !is_subclass_of($class, DeviceInterface::class)) {
                    throw new LogicException("Invalid device declaration for $id");
                }
                $key = "$id:$type";
                $this->types[$key] = $class;
                if ($plugin instanceof LegacyPlugin) {
                    $this->legacy[$key] = true;
                    $this->alias($key, $plugin->model);
                }
            }
            if ($plugin instanceof HasDeviceAliases) {
                foreach ($plugin->deviceAliases() as $name => $type) {
                    $this->alias("$id:$type", $name);
                }
            }
            if ($plugin instanceof ProvidesWidgets) {
                foreach ($plugin->widgets() as $widget) {
                    $definition = $widget->definition();
                    $key = $id.':'.$definition->id;
                    if (! isset($this->types[$key]) || isset($this->widgets[$key])) {
                        throw new LogicException("Invalid widget binding: $key");
                    }
                    $this->widgets[$key] = $definition;
                }
            }
        }
    }

    private function alias(string $key, string $model): void
    {
        $alias = strtolower(ltrim($model, '\\'));
        if (! isset($this->types[$key]) || isset($this->aliases[$alias]) || ! is_subclass_of($model, Sensor::class)) {
            throw new LogicException("Invalid sensor alias: $model");
        }
        $this->aliases[$alias] = $key;
        $this->models[$key] ??= $model;
    }

    public function widget(string $name): ?WidgetDefinition
    {
        return $this->widgets[$this->type($name)] ?? null;
    }

    public function supports(string $name): bool
    {
        return isset($this->types[$name]) || $this->supportsLegacyClass($name);
    }

    public function type(string $name): string
    {
        return isset($this->types[$name]) ? $name : ($this->aliases[strtolower(ltrim($name, '\\'))]
            ?? throw new OutOfBoundsException("Unknown device type: $name"));
    }

    public function supportsLegacyClass(string $name): bool
    {
        return isset($this->aliases[strtolower(ltrim($name, '\\'))]);
    }

    public function legacyModel(string $name): Sensor
    {
        $class = $this->models[$this->type($name)] ?? throw new OutOfBoundsException("Not a legacy sensor: $name");

        return $this->container->make($class);
    }

    public function readingsLoader(string $name): ?string
    {
        $class = $this->types[$this->type($name)];

        return is_subclass_of($class, LoadsDashboardReadings::class) ? $class : null;
    }

    public function resolve(Sensor $sensor, ?Collection $readings = null): DeviceInterface
    {
        $key = $this->type($sensor->classname);
        if (isset($this->legacy[$key])) {
            $model = $this->legacyModel($key)->newFromBuilder($sensor->getAttributes(), $sensor->getConnectionName());

            return new LegacyDevice($model);
        }

        return $this->container->make($this->types[$key], ['sensor' => $sensor, 'readings' => $readings]);
    }
}
