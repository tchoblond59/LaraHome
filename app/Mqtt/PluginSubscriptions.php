<?php

namespace App\Mqtt;

use App\Plugin;
use App\Plugins\PluginManager;
use Illuminate\Contracts\Container\Container;
use LaraHome\Contracts\Mqtt\MessageHandler;
use LaraHome\Contracts\Plugins\ProvidesMqttSubscriptions;
use PhpMqtt\Client\Contracts\MqttClient;
use Throwable;

final readonly class PluginSubscriptions
{
    public function __construct(private PluginManager $plugins, private Container $container) {}

    public function subscribe(MqttClient $client): void
    {
        if (config('plugins.preview')) {
            return;
        }

        $groups = [];
        foreach ($this->plugins->all() as $id => $plugin) {
            if (!$plugin instanceof ProvidesMqttSubscriptions || !$this->enabled($id)) {
                continue;
            }

            try {
                foreach ($plugin->mqttSubscriptions() as $filter => $handler) {
                    if (!$this->valid((string) $filter) || !is_string($handler) || !is_subclass_of($handler, MessageHandler::class)) {
                        logger()->warning('Invalid MQTT subscription', ['plugin' => $id]);
                        continue;
                    }
                    $groups[$filter][$id] = $handler;
                }
            } catch (Throwable $e) {
                logger()->error('MQTT registration failed', ['plugin' => $id, 'error' => $e::class]);
            }
        }

        foreach ($groups as $filter => $handlers) {
            $client->subscribe((string) $filter, function (string $topic, string $payload, bool $retained) use ($handlers) {
                if ($retained || strlen($payload) > 65536 || config('plugins.preview')) {
                    return;
                }
                foreach ($handlers as $id => $handler) {
                    try {
                        if ($this->enabled($id)) {
                            $this->container->make($handler)->handle($topic, $payload);
                        }
                    } catch (Throwable $e) {
                        logger()->error('MQTT handler failed', ['plugin' => $id, 'error' => $e::class]);
                    }
                }
            }, 0);
        }
    }

    private function enabled(string $id): bool
    {
        return Plugin::where('composer_name', $id)->where('enable', true)->exists();
    }

    private function valid(string $filter): bool
    {
        if (strlen($filter) > 65535 || !mb_check_encoding($filter, 'UTF-8') ||
            !preg_match('~^[^/+#\x00]+(?:/(?:[^/+#\x00]+|\+))*(?:/#)?$~D', $filter)) {
            return false;
        }

        // Reserve both MySensors namespaces, including wildcard matches on a parent.
        foreach ([config('mqtt.incoming'), config('mqtt.topic')] as $prefix) {
            if (!$prefix) {
                continue;
            }
            $parts = explode('/', $filter);
            foreach (explode('/', $prefix) as $index => $segment) {
                $part = $parts[$index] ?? null;
                if ($part === '#') {
                    return false;
                }
                if ($part !== '+' && $part !== $segment) {
                    continue 2;
                }
            }
            return false;
        }

        return true;
    }
}
