<?php

namespace App\Devices;

use App\Mqtt\MqttSender;
use App\Mqtt\MSMessage;
use UgoWarembourg\Compteurcycle\Models\CompteurCycle;

/** Keep the external plugin's protocol without loading an unrelated message for every command. */
final class CycleCounter extends CompteurCycle
{
    public function sendConfig(): void
    {
        foreach (['temps_ouverture', 'interval_cyclage', 'nb_erreurs_max'] as $setting) {
            $this->publish($this->types[$setting], $this->config->{$setting});
        }
    }

    public function sendStart($valeur): void
    {
        $this->publish($valeur, 1);
    }

    public function sendCycle($valeur): void
    {
        $this->publish($this->types['cycle'], $valeur);
    }

    private function publish(int $type, int|string $value): void
    {
        $message = new MSMessage();
        $message->fromScratch($this->node_address, $this->sensor_address, 2, 0, $type);
        $message->setMessage($value);
        MqttSender::sendMessage($message);
    }
}
