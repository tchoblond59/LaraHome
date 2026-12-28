<?php

namespace Tchoblond59\SSRelay;

use App\Mqtt\MqttSender;
use App\Mqtt\MSMessage;
use App\Plugin;
use App\Sensor;
use App\SensorState;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LaraHome\Contracts\Actions\CommandPublisher;
use LaraHome\Contracts\Data\CommandResult;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\StateReader;
use LaraHome\Contracts\Enums\CommandStatus;
use Tchoblond59\SSRelay\Events\SSRelayEvent;
use Tchoblond59\SSRelay\Models\SSRelayConfig;

final readonly class MySensorsRelay implements StateReader, CommandPublisher
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function read(): DeviceState
    {
        $node = $this->sensor->node_address;
        $child = $this->sensor->sensor_address;
        $row = $this->readings !== null
            ? $this->readings->get(SensorState::lookupKey($node, $child, 2))
            : SensorState::where(['node_address' => $node, 'sensor_address' => $child, 'command' => 1, 'type' => 2])->first();
        $on = match ($row?->value) {
            '0' => false,
            '1' => true,
            default => null,
        };

        return new DeviceState((string) $this->sensor->id, ['on' => $on], lastSeen: $row?->received_at?->toDateTimeImmutable());
    }

    public function publish(string $action, array $parameters = []): CommandResult
    {
        if ($parameters || ! in_array($action, ['on', 'off'], true)) {
            throw new InvalidArgumentException('Invalid relay command.');
        }
        abort_if(config('plugins.preview') || ! Plugin::isEnabled(SSRelayPlugin::ID), 403);
        $config = SSRelayConfig::getFromSensor($this->sensor->id);
        $message = new MSMessage();
        $message->set($this->sensor->node_address, $this->sensor->sensor_address, 'V_STATUS', 1);
        $id = (string) Str::uuid();
        $pulse = $config->type === 'temporisé';
        $value = $pulse || $action === 'on' ? '1' : '0';
        $message->setMessage($value);
        MqttSender::sendMessage($message);
        if ($pulse) {
            usleep((int) $config->delay * 1000);
            $message->setMessage('0');
            MqttSender::sendMessage($message);
        } else {
            event(new SSRelayEvent($this->sensor, $value));
        }

        return new CommandResult($id, CommandStatus::Sent);
    }
}
