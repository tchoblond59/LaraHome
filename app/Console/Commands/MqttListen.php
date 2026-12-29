<?php

namespace App\Console\Commands;

use App\Mqtt\MySensorsReceiver;
use App\Mqtt\PluginSubscriptions;
use Illuminate\Console\Command;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Contracts\MqttClient;
use Throwable;

final class MqttListen extends Command
{
    protected $signature = 'mqtt:listen {--probe : Wait for a live frame without writing or dispatching events}';

    protected $description = 'Receive MySensors and plugin messages from MQTT';

    public function handle(MqttClient $mqtt, MySensorsReceiver $receiver, PluginSubscriptions $subscriptions): int
    {
        $prefix = config('mqtt.incoming');
        if (config('plugins.preview') || ! is_string($prefix) || ! preg_match('~^[^+#/\x00]+(?:/[^+#/\x00]+)*$~D', $prefix)
            || $prefix === config('mqtt.topic')) {
            $this->error('MQTT disabled in preview or invalid incoming prefix.');

            return self::FAILURE;
        }

        $probe = $this->option('probe');
        if (! $probe) {
            // The shared storage directory survives release switches.
            $lock = fopen(storage_path('framework/mqtt-listener.lock'), 'c');
            if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Cannot acquire the MQTT listener lock.');

                return self::FAILURE;
            }
        }

        $received = false;
        $this->trap([SIGTERM, SIGINT], fn () => $mqtt->interrupt());

        try {
            $settings = (new ConnectionSettings)
                ->setUsername(config('mqtt.username'))
                ->setPassword(config('mqtt.password'));
            $mqtt->connect($settings, true);
            $mqtt->subscribe($prefix.'/+/+/+/+/+', function (string $topic, string $payload, bool $retained) use ($mqtt, $receiver, $probe, &$received) {
                try {
                    if (! $receiver->receive($topic, $payload, $retained, $probe)) {
                        return;
                    }
                    if (! $received) {
                        $this->line($probe ? 'Live frame verified' : 'First live frame processed');
                        $received = true;
                    }
                    if ($probe) {
                        $mqtt->interrupt();
                    }
                } catch (Throwable $e) {
                    $this->error('Message processing failed: '.$e::class);
                }
            }, 0);
            if ($probe) {
                $mqtt->registerLoopEventHandler(function ($client, float $elapsed) {
                    if ($elapsed >= 120) {
                        $client->interrupt();
                    }
                });
            }
            if (!$probe) {
                $subscriptions->subscribe($mqtt);
            }
            $mqtt->loop();
            $mqtt->disconnect();

            return $probe && ! $received ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('MQTT listener stopped: '.$e::class);

            return self::FAILURE;
        }
    }
}
