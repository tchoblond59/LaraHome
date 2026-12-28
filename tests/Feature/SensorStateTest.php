<?php

namespace Tests\Feature;

use App\Dashboards\WidgetData;
use App\Sensor;
use App\SensorState;
use App\User;
use App\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tchoblond59\SSMotionSensor\Models\SSMotionSensor;
use Tchoblond59\SSRelay\Models\SSRelay;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tests\TestCase;

class SensorStateTest extends TestCase
{
    use RefreshDatabase;

    private function record(string $value, array $fields = []): int
    {
        return DB::table('messages')->insertGetId($fields + [
            'node_address' => 3, 'sensor_address' => 4, 'command' => 1,
            'type' => 0, 'ack' => 0, 'value' => $value, 'created_at' => '2026-01-02 12:00:00',
        ]);
    }

    public function testBatteryAndSetReadingsCoexistAcrossRollbackAndBackfill(): void
    {
        $migration = require database_path('migrations/2026_12_28_134248_add_command_to_sensor_states_table.php');
        $migration->down();
        $this->record('21', ['sensor_address' => 255]);
        $battery = ['sensor_address' => 255, 'command' => 3];
        $this->record('66', $battery);
        $this->record('68', $battery);
        $migration->up();
        $this->assertSame('68', SensorState::currentValue(3, 255, 0, 3));
        $this->record('0', $battery);
        $this->record('old', $battery + ['created_at' => '2025-01-01 01:01:01']);
        $this->record('other', ['command' => 3, 'sensor_address' => 4]);
        $this->record('other', ['command' => 3, 'sensor_address' => 255, 'type' => 1]);
        $this->assertDatabaseCount('sensor_states', 2);
        $this->assertSame('21', SensorState::currentValue(3, 255, 0));
        $this->assertSame('0', SensorState::currentValue(3, 255, 0, 3));
        $this->assertDatabaseCount('messages', 7);
    }

    public function testPluginStateReadsAvoidHistoryAndKeepZeroAndMissingValues(): void
    {
        $sensor = ['node_address' => 3, 'sensor_address' => 4];
        $motion = new SSMotionSensor($sensor);
        $temperature = new SSTemp($sensor);
        $this->assertSame(-1, $motion->getState());
        $this->assertSame(-1, $motion->getBatteryLevel());
        $this->assertNull($temperature->getLastTemperature());
        $this->record('0');
        $busy = $this->record('1', ['type' => 16]);
        $this->record('0', ['type' => 16]);
        $this->record('0', ['command' => 3, 'sensor_address' => 255]);

        DB::enableQueryLog();
        $this->assertSame('0', $motion->getState());
        $this->assertSame('0', $motion->getBatteryLevel());
        $this->assertSame('0', $temperature->getLastTemperature());
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame(3, substr_count($queries, 'sensor_states'));
        $this->assertStringNotContainsString('messages', $queries);
        $this->assertSame($busy, $motion->getLastBusy()->id);
    }

    public function testShutterSettingsUseOnlySetReadingsForTheSelectedNode(): void
    {
        $owner = User::factory()->create();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $sensor = Sensor::create(['node_address' => 3, 'sensor_address' => 4, 'name' => 'Window',
            'device_type' => \Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE]);
        $id = DB::table('widgets')->insertGetId(['dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => 'Window']);
        $this->record('42', ['sensor_address' => 6, 'type' => 17]);
        $this->record('23', ['sensor_address' => 3]);
        $this->record('other', ['sensor_address' => 3, 'node_address' => 4]);
        $this->record('request', ['sensor_address' => 3, 'command' => 2, 'created_at' => '2026-02-01 00:00:00']);
        DB::enableQueryLog();
        $props = $this->actingAs($owner)->withoutVite()->get("/SSRollerShutter/config/$id")->assertOk()->viewData('page')['props'];
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame('42', $props['power']);
        $this->assertSame('23', $props['temperature']);
        $this->assertSame(1, substr_count($queries, 'sensor_states'));
        $this->assertStringNotContainsString('messages', $queries);
    }

    public function testLiveAndMigratedStatesRespectMessageOrderingAndKeepHistory(): void
    {
        $this->record('21');
        $winner = $this->record('0');
        $this->record('older', ['created_at' => '2026-01-01 12:00:00']);
        $this->record('undated', ['created_at' => null]);
        $this->record('request', ['command' => 2]);
        $this->record('60', ['type' => 1]);
        $this->record('other child', ['sensor_address' => 5]);
        $this->record('other node', ['node_address' => 5, 'created_at' => null]);
        $this->record('latest undated', ['node_address' => 5, 'created_at' => null]);

        $check = function () use ($winner) {
            $this->assertDatabaseCount('messages', 9);
            $this->assertDatabaseCount('sensor_states', 4);
            $this->assertDatabaseHas('sensor_states', ['message_id' => $winner, 'value' => '0']);
            $this->assertDatabaseHas('sensor_states', ['type' => 1, 'value' => '60']);
            $this->assertDatabaseHas('sensor_states', ['node_address' => 5, 'value' => 'latest undated']);
        };
        $check();
        $batteries = require database_path('migrations/2026_12_28_134248_add_command_to_sensor_states_table.php');
        $batteries->down();
        $migration = require database_path('migrations/2026_12_28_133355_create_sensor_states_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('sensor_states'));
        $migration->up();
        $batteries->up();
        $check();
    }

    public function testDashboardReadsSeveralStatesTogetherAndPluginsStillSeeHistory(): void
    {
        $this->record('19');
        $this->record('20.5');
        $this->record('1', ['type' => 2]);
        $this->record('0', ['type' => 1]);
        $this->record('0', ['type' => 16]);
        $widgets = new \Illuminate\Database\Eloquent\Collection;
        foreach ([\Tchoblond59\SSTemp\SSTempPlugin::TYPE, \Tchoblond59\SSRelay\SSRelayPlugin::TYPE, \Tchoblond59\SSMotionSensor\SSMotionSensorPlugin::TYPE] as $index => $class) {
            $sensor = new Sensor(['id' => $index + 1, 'node_address' => 3, 'sensor_address' => 4, 'device_type' => $class]);
            $widgets->push((new Widget)->setRelation('sensor', $sensor));
        }

        $data = app(WidgetData::class);
        DB::enableQueryLog();
        $cards = $data->collect($widgets);
        $values = $cards->pluck('value')->all();
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame([20.5, 1.0, 0.0], $values);
        $this->assertSame(['thermometer', 'switch', 'presence'], $cards->pluck('component')->all());
        $this->assertSame(0.0, $cards[0]['state']['humidity']);
        $this->assertSame([], $cards[0]['actions']);
        $this->assertSame([], $cards[2]['actions']);
        $this->assertSame(1, substr_count($queries, 'sensor_states'));
        $this->assertStringNotContainsString('messages', $queries);
        $this->assertSame('20.5', (new SSTemp(['node_address' => 3, 'sensor_address' => 4]))->getLastTemperature());
    }
}
