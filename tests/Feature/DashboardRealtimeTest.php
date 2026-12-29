<?php

namespace Tests\Feature;

use App\Dashboards\DashboardRealtime;
use App\Sensor;
use App\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardRealtimeTest extends TestCase
{
    use RefreshDatabase;

    public function testOnlyAuthorizedUsersCanSubscribeToTheDashboard(): void
    {
        config([
            'broadcasting.dashboard_enabled' => true,
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test',
        ]);
        require base_path('routes/channels.php');

        $owner = User::factory()->create();
        $id = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $url = '/broadcasting/auth';
        $request = ['channel_name' => "private-dashboard.$id", 'socket_id' => '12.345'];
        $messages = ['channel_name' => 'private-messages'] + $request;
        $this->postJson($url, $messages)->assertUnauthorized();
        $this->postJson($url, $request)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($url, $request)->assertForbidden();
        $this->actingAs($owner)->postJson($url, $request)->assertOk()->assertJsonStructure(['auth'])
            ->assertJsonPath('channel_data', json_encode(['user_id' => (string) $owner->id]));
        $this->postJson($url, $messages)->assertOk()->assertJsonStructure(['auth'])
            ->assertJsonPath('channel_data', json_encode(['user_id' => (string) $owner->id]));
        $this->postJson($url, ['channel_name' => 'private-other'] + $request)->assertUnprocessable();
    }

    public function testReadingOnlyRefreshesDistinctBoardsDisplayingThatSensor(): void
    {
        config(['broadcasting.dashboard_enabled' => true]);
        $owner = User::factory()->create();
        $board = fn () => DB::table('dashboards')->insertGetId(['name' => 'Board', 'user_id' => $owner->id]);
        $target = $board();
        foreach ([1, 2] as $child) {
            $sensor = Sensor::create([
                'name' => 'Relay', 'node_address' => 3, 'sensor_address' => $child,
                'device_type' => \Tchoblond59\SSRelay\SSRelayPlugin::TYPE,
            ]);
            $widget = [
                'dashboard_id' => $child === 1 ? $target : $board(),
                'sensor_id' => $sensor->id, 'name' => 'Relay',
            ];
            DB::table('widgets')->insert([$widget, $widget]);
        }

        $driver = \Mockery::mock();
        Broadcast::shouldReceive('connection')->once()->with('reverb')->andReturn($driver);
        $driver->shouldReceive('broadcast')->once()->with(
            \Mockery::on(fn ($channels) => count($channels) === 1 && (string) $channels[0] === "private-dashboard.$target"),
            'dashboard.changed',
            ['type' => 'refresh']
        );
        app(DashboardRealtime::class)->reading(3, 1);
    }
}
