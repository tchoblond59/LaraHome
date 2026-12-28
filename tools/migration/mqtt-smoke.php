<?php

require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('testing') || config('mqtt.host') !== 'larahome-migration-mqtt') {
    throw new RuntimeException('Use the isolated migration broker only.');
}
$app->make(Illuminate\Contracts\Console\Kernel::class)->call('migrate', ['--force' => true]);
$received = null;
$subscriber = new PhpMqtt\Client\Mqtt3Client(config('mqtt.host'), 1883);
$subscriber->connect();
$subscriber->subscribe('migration/12/3/1/1/2', function ($topic, $payload) use (&$received, $subscriber) {
    $received = [$topic, $payload];
    $subscriber->interrupt();
}, 0);
$message = new App\Mqtt\MSMessage(0);
$message->set(12, 3, 'V_STATUS', 1);
$message->setMessage('1');
App\Mqtt\MqttSender::sendMessage($message);
try {
    $subscriber->loop(true, true, 5);
} finally {
    $subscriber->disconnect();
}
if ($received !== ['migration/12/3/1/1/2', '1']) {
    throw new RuntimeException('MQTT wire topic or payload mismatch.');
}
echo "MQTT publish and receipt validated on isolated Mosquitto.\n";
