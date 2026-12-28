<?php

namespace App\Devices;

use App\Plugins\PluginManager;
use App\Sensor;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Devices\BatchStateProvider;
use LaraHome\Contracts\Devices\DeviceInterface;
use LaraHome\Contracts\Plugins\HasDeviceLifecycle;
use LaraHome\Contracts\Plugins\ProvidesSettings;
use LaraHome\Contracts\Widgets\ProvidesWidgets;
use LogicException;
use OutOfBoundsException;

final class DeviceRegistry
{
    private array $types = [];
    private array $widgets = [];
    private array $settings = [];

    public function __construct(private PluginManager $plugins, private Container $container)
    {
        foreach ($plugins->all() as $id => $plugin) {
            foreach ($plugin->devices() as $type => $class) {
                if (! is_string($type) || trim($type) === '' || str_contains($type, ':')
                    || ! is_subclass_of($class, DeviceInterface::class)) {
                    throw new LogicException("Invalid device declaration for $id");
                }
                $this->types[$id.':'.$type] = $class;
            }
            if ($plugin instanceof ProvidesSettings) {
                foreach ($plugin->settingsRoutes() as $type => $route) {
                    $key = $id.':'.$type;
                    if (! isset($this->types[$key]) || ! is_string($route) || trim($route) === '') {
                        throw new LogicException("Invalid settings route for $key");
                    }
                    $this->settings[$key] = $route;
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

    public function widget(string $type): ?WidgetDefinition
    {
        return $this->widgets[$type] ?? null;
    }

    public function settingsRoute(string $type): ?string
    {
        return $this->settings[$type] ?? null;
    }

    public function supports(string $type): bool
    {
        return isset($this->types[$type]);
    }

    public function type(string $name): string
    {
        return $this->supports($name) ? $name : throw new OutOfBoundsException("Unknown device type: $name");
    }

    public function lifecycle(Sensor $sensor): ?HasDeviceLifecycle
    {
        $plugin = $this->plugins->get(explode(':', $this->type($sensor->device_type))[0]);

        return $plugin instanceof HasDeviceLifecycle ? $plugin : null;
    }

    public function readingsLoader(string $name): ?string
    {
        $class = $this->types[$this->type($name)];

        return is_subclass_of($class, BatchStateProvider::class) ? $class : null;
    }

    public function resolve(Sensor $sensor, ?Collection $readings = null): DeviceInterface
    {
        $key = $this->type($sensor->device_type);

        return $this->container->make($this->types[$key], ['sensor' => $sensor, 'readings' => $readings]);
    }
}
