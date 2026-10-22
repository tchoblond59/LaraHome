<?php

namespace Tests\Feature;

use App\Events\MSMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EventApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function testInvalidApiKeyCannotInsertSensorMessages()
    {
        config(['services.events.id' => 'test-events', 'services.events.key' => 'expected-key']);
        $this->post('/api/test-events', ['api_key' => 'wrong-key'])->assertSee('nok');
        $this->assertDatabaseCount('messages', 0);
    }

    public function testValidApiKeyStoresMessageAndDispatchesEvent()
    {
        config(['services.events.id' => 'test-events', 'services.events.key' => 'expected-key']);
        Event::fake([MSMessageEvent::class]);
        $this->post('/api/test-events', [
            'api_key' => 'expected-key', 'node_id' => 12, 'child_sensor_id' => 3,
            'command' => 1, 'ack' => 0, 'type' => 0, 'payload' => '23',
        ])->assertSee('ok');
        $this->assertDatabaseHas('messages', ['node_address' => 12, 'sensor_address' => 3, 'value' => '23']);
        Event::assertDispatched(MSMessageEvent::class);
    }
}
