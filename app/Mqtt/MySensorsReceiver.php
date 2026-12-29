<?php

namespace App\Mqtt;

use App\Dashboards\DashboardRealtime;
use App\Events\MSMessageEvent;
use App\Message;
use App\Messages\MessageDescriptionResolver;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Throwable;

final class MySensorsReceiver
{
    public function __construct(
        private readonly DashboardRealtime $live,
        private readonly MessageDescriptionResolver $descriptions,
    ) {}

    public function receive(string $topic, string $payload, bool $retained, bool $probe = false): bool
    {
        $prefix = preg_quote(config('mqtt.incoming'), '~');
        if ($retained || ! preg_match("~^{$prefix}/([0-9]{1,3})/([0-9]{1,3})/([0-4])/([01])/([0-9]{1,3})$~D", $topic, $parts)
            || max((int) $parts[1], (int) $parts[2], (int) $parts[5]) > 255
            || ! mb_check_encoding($payload, 'UTF-8') || mb_strlen($payload) > 255) {
            return false;
        }

        if ($probe) {
            return true;
        }

        $message = new Message;
        $message->node_address = (int) $parts[1];
        $message->sensor_address = (int) $parts[2];
        $message->command = (int) $parts[3];
        $message->ack = (int) $parts[4];
        $message->type = (int) $parts[5];
        $message->value = $payload;
        $message->saveOrFail();

        event(new MSMessageEvent(new MSMessage($message), $message->id));
        $this->live->reading($message->node_address, $message->sensor_address);

        if (config('broadcasting.dashboard_enabled')) {
            try {
                $this->descriptions->describe([$message]);
                Broadcast::connection('reverb')->broadcast(
                    [new PrivateChannel('messages')], 'message.received',
                    $message->only(['id', 'created_at', 'node_address', 'sensor_address', 'command', 'type', 'ack', 'value', 'description'])
                );
            } catch (Throwable $error) {
                Log::warning('Message push failed', ['exception' => $error::class]);
            }
        }

        return true;
    }
}
