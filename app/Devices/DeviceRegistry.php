<?php

namespace App\Devices;

use App\Plugins\LegacyPlugin;
use App\Plugins\PluginManager;
use App\Sensor;
use Illuminate\Contracts\Container\Container;
use LaraHome\Contracts\Devices\DeviceInterface;
use LogicException;
use OutOfBoundsException;

final class DeviceRegistry
{
    private array $types = [];
    private array $models = [];
    private array $aliases = [];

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
                    $alias = strtolower(ltrim($plugin->model, '\\'));
                    if (isset($this->aliases[$alias])) {
                        throw new LogicException("Duplicate sensor model: $alias");
                    }
                    $this->aliases[$alias] = $key;
                    $this->models[$key] = $plugin->model;
                }
            }
        }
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

    public function resolve(Sensor $sensor): DeviceInterface
    {
        $key = $this->type($sensor->classname);
        if (isset($this->models[$key])) {
            $model = $this->legacyModel($key)->newFromBuilder($sensor->getAttributes(), $sensor->getConnectionName());

            return new LegacyDevice($model);
        }

        return $this->container->make($this->types[$key], ['sensor' => $sensor]);
    }
}
