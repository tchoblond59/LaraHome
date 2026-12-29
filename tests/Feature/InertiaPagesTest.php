<?php

namespace Tests\Feature;

use App\Sensor;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InertiaPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['plugins.preview' => true]);
    }

    private function page(string $path, string $component): void
    {
        $this->get($path)->assertOk()->assertViewHas('page', fn ($page) => $page['component'] === $component);
    }

    public function testMessagePaginationPreservesFiltersWithoutCountingHistory(): void
    {
        $this->actingAs(User::factory()->create());
        $row = ['node_address' => 1, 'sensor_address' => 2, 'command' => 0,
            'type' => 0, 'ack' => 0, 'value' => '23', 'created_at' => now()];
        DB::table('messages')->insert(array_fill(0, 51, $row));
        DB::table('messages')->insert(array_replace($row, ['command' => 1]));

        DB::enableQueryLog();
        $first = $this->get('/message?command=0&type=0')->assertOk()->viewData('page')['props']['messages'];
        $this->assertSame(range(51, 2), array_column($first['data'], 'id'));
        $this->assertArrayNotHasKey('total', $first);
        $this->assertStringContainsString('command=0', $first['next_page_url']);
        $second = $this->get($first['next_page_url'])->assertOk()->viewData('page')['props']['messages'];
        $this->assertSame([1], array_column($second['data'], 'id'));
        $this->assertNull($second['next_page_url']);
        $this->assertNotNull($second['prev_page_url']);
        foreach (DB::getQueryLog() as $query) {
            $this->assertDoesNotMatchRegularExpression('/count[(].*from .*messages/i', $query['query']);
        }
    }

    public function testSessionAndAdministrationScreens(): void
    {
        foreach (['/login', '/password/reset', '/password/reset/test-token'] as $path) {
            $this->page($path, 'Auth');
        }
        $this->get('/commands')->assertRedirect('/login');
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin']));
        $this->actingAs($admin);
        $this->get('/login')->assertRedirect('/');
        foreach (['/role', '/role/create', '/permission', '/permission/create', '/user', '/user/create', '/user/edit/'.$admin->id] as $path) {
            $this->page($path, 'Management');
        }
        $this->page('/plugins', 'Plugins');
        $this->post('/plugins/discover')->assertRedirect('/plugins');
        $this->post('/plugins/discover')->assertRedirect('/plugins');
        $this->assertDatabaseCount('plugins', count(app(\App\Plugins\PluginManager::class)->all()));
        $relay = \App\Plugin::where("composer_name", "tchoblond59/ssrelay")->firstOrFail();
        $this->assertSame("tchoblond59/ssrelay", $relay->composer_name);
        $this->post("/plugins/enable", ["plugin" => $relay->id])->assertRedirect();
        $this->post("/plugins/discover")->assertRedirect();
        $this->assertTrue((bool) $relay->fresh()->enable);
        $this->post("/plugins/disable", ["plugin" => $relay->id])->assertRedirect();
        $this->assertFalse((bool) $relay->fresh()->enable);
        $this->page('/plugins', 'Plugins');
        $this->post('/widget/commande/1', ['action' => 208])->assertForbidden();
        $this->page('/message?command=0&type=0', 'Messages');
        $this->page('/commands', 'Automation');
        $this->page('/scenarios', 'Automation');
        $this->page('/spotify/config', 'Spotify');
        $this->actingAs(User::factory()->create())->post('/user/update/'.$admin->id, [
            'name' => 'Other', 'email' => 'other@example.test',
        ])->assertForbidden();
        $this->get('/missing-page')->assertNotFound()->assertViewHas('page', fn ($page) => $page['component'] === 'Error');
    }

    public function testLightPeriodsStayOnTheWidgetAndCanBeDetached(): void
    {
        $owner = User::factory()->create();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $sensor = Sensor::create(['name' => 'Light', 'node_address' => 1, 'sensor_address' => 2,
            'device_type' => \Tchoblond59\LaraLight\LaraLightPlugin::TYPE]);
        $widget = DB::table('widgets')->insertGetId(['dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => 'Light']);
        $config = DB::table('ll_configs')->insertGetId(['relay_id' => $sensor->id, 'mode' => 'time']);
        $period = DB::table('ll_periods_levels')->insertGetId(['from' => '08:00:00', 'to' => '10:00:00', 'light_level' => 60]);
        $payload = ['widget_id' => $widget, 'relay_id' => $sensor->id, 'period' => $period];
        $url = '/LaraLight/config/assignPeriod';
        $this->actingAs($owner)->from('/dashboard/show/'.$board);
        foreach ([true, true, false] as $assigned) {
            $this->post($url, $payload + ['assigned' => $assigned])->assertRedirect('/LaraLight/widget/'.$widget);
            $this->assertSame((int) $assigned, DB::table('ll_periods_configs')
                ->where('configuration_id', $config)->where('ll_periods_levels_id', $period)->count());
        }
        $this->assertDatabaseHas('ll_periods_levels', ['id' => $period]);
        $this->actingAs(User::factory()->create())->post($url, $payload)->assertForbidden();
    }

    public function testSettingsAreScopedToTheDashboardAndUseVue(): void
    {
        $owner = User::factory()->create();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $this->actingAs($owner);
        foreach (['relay' => 'widget/SSRelay', 'motion' => 'widget/ssmotion/infos', 'temperature' => 'widget/SSTemp',
            'light' => 'LaraLight/widget', 'shutter' => 'SSRollerShutter/config'] as $kind => $url) {
            $sensor = Sensor::create(['name' => $kind, 'node_address' => 1, 'sensor_address' => 2, 'device_type' => match ($kind) {
                'light' => \Tchoblond59\LaraLight\LaraLightPlugin::TYPE,
                'shutter' => \Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE,
                'relay' => \Tchoblond59\SSRelay\SSRelayPlugin::TYPE,
                'temperature' => \Tchoblond59\SSTemp\SSTempPlugin::TYPE,
                'motion' => \Tchoblond59\SSMotionSensor\SSMotionSensorPlugin::TYPE,
            }]);
            $id = DB::table('widgets')->insertGetId(['dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => $kind]);
            $this->page('/'.$url.'/'.($kind === 'temperature' ? $sensor->id : $id), explode(':', $sensor->device_type)[0].'::Settings');
        }
        $this->post('/SSRollerShutter/calibrate/'.$sensor->id)->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->post('/SSRollerShutter/addCommande/'.$sensor->id, ['nom' => 'Outside', 'commande' => 29])->assertForbidden();
        $this->get('/SSRollerShutter/config/'.$id)->assertForbidden();
        $this->post('/widget/update/'.$id, ['name' => 'Outsider'])->assertForbidden();
    }
}
