<?php

namespace Tests\Feature;

use App\Sensor;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WidgetLayoutTest extends TestCase
{
    use RefreshDatabase;

    private int $board;
    private array $rows;
    private int $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
        $this->actingAs($user);
        $this->board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $user->id]);
        $other = DB::table('dashboards')->insertGetId(['name' => 'Garage', 'user_id' => $user->id]);
        $sensor = Sensor::create([
            'name' => 'Relay', 'node_address' => 3, 'sensor_address' => 1,
            'classname' => \Tchoblond59\SSRelay\Models\SSRelay::class,
        ]);
        $insert = fn ($board) => DB::table('widgets')->insertGetId([
            'dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => 'Switch',
        ]);
        $this->rows = [
            ['id' => $insert($this->board), 'width' => 1, 'height' => 1, 'color' => null, 'icon' => null],
            ['id' => $insert($this->board), 'width' => 3, 'height' => 2, 'color' => '#486ad9', 'icon' => 'sun'],
        ];
        $this->foreign = $insert($other);
    }

    public function testLayoutSurvivesReloadAndCanReturnToDefaults(): void
    {
        $url = route('dashboard.layout', $this->board);
        $this->put($url, ['widgets' => array_reverse($this->rows)])->assertRedirect(route('dashboard', $this->board));
        $this->withoutVite()->get(route('dashboard', $this->board))->assertViewHas('page', function ($page) {
            $data = $page['props']['widgets'];
            return $data[0]['id'] === $this->rows[1]['id'] && $data[0]['width'] === 3
                && $data[0]['height'] === 2 && $data[0]['icon'] === 'sun' && $data[0]['color'] === '#486ad9';
        });
        $this->rows[1]['color'] = $this->rows[1]['icon'] = null;
        $this->put($url, ['widgets' => $this->rows])->assertRedirect();
        $this->assertDatabaseHas('widgets', $this->rows[1] + ['position' => 1]);
    }

    public function testBadLayoutsAreRejectedWithoutPartialWrites(): void
    {
        $url = route('dashboard.layout', $this->board);
        foreach ([
            ['id' => $this->foreign], ['id' => $this->rows[0]['id']], ['width' => 5], ['height' => 0],
            ['icon' => 'bad'], ['color' => 'url(invalid)'], ['dashboard_id' => $this->board],
        ] as $invalid) {
            $this->putJson($url, ['widgets' => [$this->rows[0], $invalid + $this->rows[1]]])->assertUnprocessable();
        }
        $this->putJson($url, ['widgets' => [$this->rows[0]]])->assertUnprocessable();
        $this->assertSame(0, DB::table('widgets')->whereNotNull('position')->count());
    }

    public function testAnotherAccountCannotSaveTheLayout(): void
    {
        $other = User::create(['name' => 'Guest', 'email' => 'guest@example.test', 'password' => 'unused']);
        $this->actingAs($other)->putJson(route('dashboard.layout', $this->board), ['widgets' => $this->rows])
            ->assertForbidden();
    }
}
