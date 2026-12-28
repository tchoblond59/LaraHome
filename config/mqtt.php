<?php

return [
    'host' => env('MQTT_IP', '127.0.0.1'),
    'port' => (int) env('MQTT_PORT', 1883),
    'topic' => env('MQTT_TOPIC', ''),
    'incoming' => env('MQTT_INCOMING_TOPIC', 'mysensors-out'),
    'username' => env('MQTT_USERNAME'),
    'password' => env('MQTT_PASSWORD'),
];
