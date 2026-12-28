<?php

namespace Tests\Feature;

use App\Dashboards\WidgetData;
use App\Sensor;
use App\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tchoblond59\SSRelay\Models\SSRelay;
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
        $migration = require database_path('migrations/2026_12_28_133355_create_sensor_states_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('sensor_states'));
        $migration->up();
        $check();
    }

    public function testDashboardReadsSeveralStatesTogetherAndPluginsStillSeeHistory(): void
    {
        $this->record('19');
        $this->record('20.5');
        $this->record('1', ['type' => 2]);
        $widgets = new \Illuminate\Database\Eloquent\Collection;
        foreach ([SSTemp::class, SSRelay::class] as $class) {
            $sensor = new Sensor(['node_address' => 3, 'sensor_address' => 4, 'classname' => $class]);
            $widgets->push((new Widget)->setRelation('sensor', $sensor));
        }

        $data = app(WidgetData::class);
        DB::enableQueryLog();
        $values = $data->collect($widgets)->pluck('value')->all();
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame([20.5, 1.0], $values);
        $this->assertSame(1, substr_count($queries, 'sensor_states'));
        $this->assertStringNotContainsString('messages', $queries);
        $this->assertSame('20.5', (new SSTemp(['node_address' => 3, 'sensor_address' => 4]))->getLastTemperature());
    }
}
