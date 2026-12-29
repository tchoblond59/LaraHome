<?php

namespace Tests\Feature;

use App\Mqtt\PluginSubscriptions;
use App\Plugin;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Mqtt\MessageHandler;
use LaraHome\Contracts\Plugins\ProvidesMqttSubscriptions;
use Mockery;
use PhpMqtt\Client\Contracts\MqttClient;
use Tests\TestCase;

class PluginSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    public function testExternalPresenceReachesLightWithoutCreatingMySensorsHistory(): void
    {
        config(['mqtt.incoming' => 'house/out', 'mqtt.topic' => 'house/in', 'plugins.preview' => false]);
        $radar = \App\Sensor::create(['node_address' => 80, 'sensor_address' => 1,
            'name' => 'Radar', 'device_type' => 'test/radar:presence']);
        $light = \App\Sensor::create(['node_address' => 81, 'sensor_address' => 2,
            'name' => 'Lamp', 'device_type' => 'tchoblond59/laralight:light']);
        \Illuminate\Support\Facades\DB::table('ll_configs')->insert([
            'relay_id' => $light->id, 'pir_sensor_id' => $radar->id, 'mode' => 'auto',
        ]);
        Plugin::create(['composer_name' => 'test/radar', 'enable' => true]);
        $this->app->instance(RadarHandler::class, new RadarHandler($radar->id));
        $manager = new PluginManager(new TestSubscription('test/radar', RadarHandler::class));
        $client = $this->mock(MqttClient::class);
        $client->shouldReceive('subscribe')->once()->with('external/+/state', Mockery::type('callable'), 0)
            ->andReturnUsing(function ($filter, $callback) use (&$receive) { $receive = $callback; });
        $client->shouldReceive('connect')->once();
        $client->shouldReceive('publish')->once()->with('house/in/81/2/1/1/3', '100', 0, false);
        $client->shouldReceive('disconnect')->once();
        (new PluginSubscriptions($manager, $this->app))->subscribe($client);
        $receive('external/1/state', 'occupied', false);
        $receive('external/1/state', 'occupied', false);
        $this->assertDatabaseHas('ll_observations', ['sensor_id' => $radar->id, 'present' => true]);
        $this->assertDatabaseHas('ll_configs', ['relay_id' => $light->id, 'state' => 100]);
        $this->assertDatabaseCount('messages', 0);
    }

    public function testOnlyLiveMessagesAreRoutedAndHandlerFailuresAreIsolated(): void
    {
        config(['mqtt.incoming' => 'house/out', 'mqtt.topic' => 'house/in', 'plugins.preview' => false]);
        $manager = new PluginManager(new TestSubscription('test/broken', BrokenHandler::class),
            new TestSubscription('test/ok', RecordingHandler::class));
        foreach ($manager->all() as $name => $plugin) {
            Plugin::create(['composer_name' => $name, 'enable' => true]);
        }
        $this->app->instance(PluginManager::class, $manager);
        $recorder = new RecordingHandler();
        $this->app->instance(RecordingHandler::class, $recorder);
        $client = $this->mock(MqttClient::class);
        $client->shouldReceive('connect')->once();
        $client->shouldReceive('subscribe')->once()->with('house/out/+/+/+/+/+', Mockery::type('callable'), 0);
        $client->shouldReceive('subscribe')->once()->with('external/+/state', Mockery::type('callable'), 0)
            ->andReturnUsing(function ($filter, $callback) use (&$receive) { $receive = $callback; });
        $client->shouldReceive('loop')->once()->andReturnUsing(function () use (&$receive) {
            $receive('external/1/state', 'stale', true);
            $receive('external/1/state', str_repeat('x', 65537), false);
            $receive('external/1/state', 'live', false);
            Plugin::query()->update(['enable' => false]);
            $receive('external/1/state', 'disabled', false);
        });
        $client->shouldReceive('disconnect')->once();
        $this->artisan('mqtt:listen')->assertSuccessful();
        self::assertSame(['live'], $recorder->messages);
        $this->assertDatabaseCount('messages', 0);
        app(PluginSubscriptions::class)->subscribe($client);
    }
}

final readonly class TestSubscription implements ProvidesMqttSubscriptions
{
    public function __construct(private string $id, private string $handler) {}
    public function definition(): PluginDefinition { return new PluginDefinition($this->id, 'Example', 'Test'); }
    public function devices(): array { return []; }
    public function mqttSubscriptions(): array
    {
        return array_fill_keys(['external/+/state', '#', 'house/#', 'house/+/state', 'house/out/1',
            'house/in/1', 'invalid/#/suffix', 'bad/a+'], $this->handler);
    }
}

final class BrokenHandler implements MessageHandler
{
    public function handle(string $topic, string $payload): void { throw new \RuntimeException(); }
}

final class RecordingHandler implements MessageHandler
{
    public array $messages = [];
    public function handle(string $topic, string $payload): void { $this->messages[] = $payload; }
}

final readonly class RadarHandler implements MessageHandler
{
    public function __construct(private int $sensorId) {}

    public function handle(string $topic, string $payload): void
    {
        event(new \LaraHome\Contracts\Events\PresenceChanged($this->sensorId, $payload === 'occupied'));
    }
}
