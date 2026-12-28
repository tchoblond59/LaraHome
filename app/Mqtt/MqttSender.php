<?php

namespace App\Mqtt;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Contracts\MqttClient;

class MqttSender
{
    public static function sendMessage(MSMessage $message)
    {
        $message->setTopicPrefix(config('mqtt.topic'));
        $mqtt = app(MqttClient::class);
        $settings = (new ConnectionSettings())
            ->setUsername(config('mqtt.username'))
            ->setPassword(config('mqtt.password'));

        $mqtt->connect($settings, true);
        try {
            // SAM used the topic:// prefix internally; it was never part of the wire topic.
            $topic = substr($message->getTopic(), strlen('topic://'));
            $mqtt->publish($topic, (string) $message->getMessage(), 0, false);
        } finally {
            $mqtt->disconnect();
        }
    }
}
