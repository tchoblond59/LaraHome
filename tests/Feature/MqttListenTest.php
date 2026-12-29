<?php

namespace Tests\Feature;

use App\Events\MSMessageEvent;
use App\Mqtt\MySensorsReceiver;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use PhpMqtt\Client\Contracts\MqttClient;
use Tests\TestCase;

class MqttListenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mqtt.incoming' => 'house/out', 'mqtt.topic' => 'house/in', 'plugins.preview' => false]);
        Event::fake([MSMessageEvent::class]);
    }

    public function testStoredFrameIsPushedPrivatelyEvenWithoutWidgets(): void
    {
        config(['broadcasting.dashboard_enabled' => true]);
        $driver = Mockery::mock();
        \Illuminate\Support\Facades\Broadcast::shouldReceive('connection')->once()->with('reverb')->andReturn($driver);
        $driver->shouldReceive('broadcast')->once()->with(
            Mockery::on(fn ($channels) => count($channels) === 1 && (string) $channels[0] === 'private-messages'),
            'message.received',
            Mockery::on(fn ($row) => $row['value'] === '0' && $row['command'] === 0 && $row['type'] === 0
                && $row['node_address'] === 1 && $row['sensor_address'] === 2 && $row['ack'] === 0
                && $row['description']['matches'][0]['id'] === 'larahome'
                && isset($row['created_at']) && \App\Message::whereKey($row['id'])->exists())
        );
        $receiver = app(MySensorsReceiver::class);
        $receiver->receive('house/out/1/2/0/0/0', '0', true);
        $receiver->receive('house/out/1/2/0/0/0', '0', false, true);
        $this->assertTrue($receiver->receive('house/out/1/2/0/0/0', '0', false));
    }

    private function broker(bool $probe): void
    {
        $client = $this->mock(MqttClient::class);
        $client->shouldReceive('connect')->once()->with(Mockery::any(), true);
        $client->shouldReceive('subscribe')->once()->with('house/out/+/+/+/+/+', Mockery::type('callable'), 0)
            ->andReturnUsing(function ($filter, $callback) use (&$receive) {
                $receive = $callback;
            });
        if ($probe) {
            $client->shouldReceive('registerLoopEventHandler')->once()->andReturnSelf();
            $client->shouldReceive('interrupt')->once();
        }
        $client->shouldReceive('loop')->once()->andReturnUsing(function () use (&$receive) {
            $receive('house/out/12/3/1/0/0', 'old', true);
            $receive('house/out/12/3/1/0/0', '0', false);
        });
        $client->shouldReceive('disconnect')->once();
    }

    public function testLiveMessageIsStoredAndDeliveredLocally(): void
    {
        $this->broker(false);
        $this->artisan('mqtt:listen')->assertSuccessful();
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseHas('messages', ['node_address' => 12, 'sensor_address' => 3, 'value' => '0']);
        $this->assertDatabaseHas('sensor_states', ['node_address' => 12, 'sensor_address' => 3, 'type' => 0, 'value' => '0']);
        Event::assertDispatchedTimes(MSMessageEvent::class, 1);
        Event::assertDispatched(MSMessageEvent::class, fn ($event) => $event->valeur === '0' && ! ($event instanceof ShouldBroadcast));
    }

    public function testProbeDoesNotPersistOrDispatch(): void
    {
        $this->broker(true);
        $this->artisan('mqtt:listen --probe')->assertSuccessful();
        $this->assertDatabaseCount('messages', 0);
        Event::assertNotDispatched(MSMessageEvent::class);
    }

    public function testInvalidTopicsAndPayloadsAreIgnored(): void
    {
        $receiver = app(MySensorsReceiver::class);
        foreach (['in/1/2/1/0/0', 'out/256/2/1/0/0', 'out/1/2/5/0/0', 'out/1/2/1/2/0', 'out/1/2/1/0/0/extra', 'out/x/2/1/0/0'] as $path) {
            $this->assertFalse($receiver->receive('house/'.$path, '23', false));
        }
        $this->assertFalse($receiver->receive('house/out/1/2/1/0/0', str_repeat('x', 256), false));
        $this->assertDatabaseCount('messages', 0);
        $this->post('/api/test-events')->assertNotFound();
    }

    public function testPreviewAndOverlappingTopicsAreBlocked(): void
    {
        $this->mock(MqttClient::class)->shouldNotReceive('connect');
        config(['plugins.preview' => true]);
        $this->artisan('mqtt:listen')->assertFailed();
        config(['plugins.preview' => false, 'mqtt.incoming' => 'house/in']);
        $this->artisan('mqtt:listen')->assertFailed();
    }
}
