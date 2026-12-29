<?php

namespace Tests\Feature;

use App\Devices\DeviceRegistry;
use Tchoblond59\SSRelay\Relay;
use App\Plugins\PluginManager;
use App\Sensor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Devices\DeviceInterface;
use LaraHome\Contracts\Plugins\PluginInterface;
use LogicException;
use OutOfBoundsException;
use Tchoblond59\SSRelay\Models\SSRelay;
use Tests\TestCase;

class DeviceRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function testOnePluginCanOfferSeparateControlsAndDiagnosticWidgets(): void
    {
        $id = 'tchoblond59/laralight';
        \App\Plugin::updateOrCreate(['composer_name' => $id], ['enable' => true]);
        $options = array_column(app(PluginManager::class)->deviceOptions(), 'name', 'device_type');
        self::assertSame('LaraLight · Éclairage', $options[$id.':light']);
        self::assertSame('LaraLight · Diagnostic UltiLight', $options[$id.':ultilight']);
        $registry = app(DeviceRegistry::class);
        self::assertSame('dimmer', $registry->widget($id.':light')->component);
        self::assertSame('ultilight', $registry->widget($id.':ultilight')->component);
    }

    public function testStableDeviceTypesResolveWithoutAdditionalQueries(): void
    {
        $sensor = Sensor::create([
            'name' => 'Kitchen', 'node_address' => 1, 'sensor_address' => 2,
            'device_type' => \Tchoblond59\SSRelay\SSRelayPlugin::TYPE,
        ]);
        $registry = app(DeviceRegistry::class);
        $key = 'tchoblond59/ssrelay:relay';
        $this->assertSame($key, $registry->type($sensor->device_type));
        DB::enableQueryLog();
        $device = $registry->resolve($sensor);
        $this->assertSame([], DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertInstanceOf(Relay::class, $device);
        $this->assertSame((string) $sensor->id, $device->id());
        $this->assertSame($device->id(), $device->state()->deviceId);
        $this->assertSame($sensor->device_type, $sensor->fresh()->device_type);
    }

    public function testDashboardExposesRelayDataAndScopesCommandsToTheOwner(): void
    {
        $user = \App\User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
        $id = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $user->id]);
        $relay = Sensor::create([
            'name' => 'Kitchen', 'node_address' => 1, 'sensor_address' => 2,
            'device_type' => \Tchoblond59\SSRelay\SSRelayPlugin::TYPE,
        ]);
        $wid = DB::table('widgets')->insertGetId(['name' => 'Kitchen relay', 'dashboard_id' => $id, 'sensor_id' => $relay->id]);

        config(['plugins.preview' => true]);
        $this->actingAs($user)->withoutVite()->get("/dashboard/show/$id")
            ->assertOk()->assertViewHas('page', fn ($page) => $page['component'] === 'Dashboard'
                && $page['props']['widgets'][0]['plugin'] === 'tchoblond59/ssrelay'
                && $page['props']['widgets'][0]['stateKey'] === 'on'
                && $page['props']['widgets'][0]['component'] === 'switch'
                && array_column($page['props']['widgets'][0]['actions'], 'id') === ['on', 'off']
                && $page['props']['widgets'][0]['kind'] === 'relay'
                && $page['props']['widgets'][0]['name'] === 'Kitchen relay');
        $url = "/dashboard/$id/widget/$wid/action";
        $this->postJson($url, ['action' => 'on'])->assertOk()->assertJsonPath('status', 'simulated');
        $this->postJson($url, ['action' => 'open'])->assertUnprocessable();
        $this->postJson($url, ['action' => 'on', 'value' => 1])->assertUnprocessable();
        $other = \App\User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'unused']);
        $this->actingAs($other)->postJson($url, ['action' => 'on'])->assertForbidden();
        $this->postJson("/dashboard/deletewidget/$id", ['widget' => $wid])->assertForbidden();
        $this->postJson("/dashboard/addwidget/$id", ['sensor' => $relay->id, 'name' => 'Test'])->assertForbidden();
        $this->assertDatabaseCount('widgets', 1);
    }

    public function testPreviewEditsTheBoardButDoesNotSendHardwareCommands(): void
    {
        config(['plugins.preview' => true]);
        $owner = \App\User::create(['name' => 'Owner', 'email' => 'preview@example.test', 'password' => 'unused']);
        $id = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $sensor = Sensor::create([
            'name' => 'Living room', 'node_address' => 3, 'sensor_address' => 1,
            'device_type' => \Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE,
        ]);
        $this->actingAs($owner)->post("/dashboard/addwidget/$id", [
            'sensor' => $sensor->id, 'name' => 'Window',
        ])->assertRedirect();
        $widget = \App\Widget::sole();
        $path = "/dashboard/$id/widget/$widget->id/action";
        $this->postJson($path, ['action' => 'position', 'value' => 101])->assertUnprocessable();
        $this->postJson($path, ['action' => 'position', 'value' => 60])->assertJsonPath('status', 'simulated');
        $this->post("/dashboard/deletewidget/$id", ['widget' => $widget->id])->assertRedirect();
        $this->assertDatabaseCount('widgets', 0);
        $this->assertDatabaseCount('sensors', 1);

        $scene = DB::table('scenarios')->insertGetId(['name' => 'Morning', 'enable' => true]);
        $this->post("/dashboard/addScenario/$id", ['scenario' => $scene])->assertRedirect();
        $row = \App\ScenarioWidget::sole();
        $this->postJson("/dashboard/$id/scenario/$row->id/play")->assertJsonPath('status', 'simulated');
        $this->post("/dashboard/deleteScenario/$id", ['scenario' => $row->id])->assertRedirect();
        $this->assertDatabaseCount('scenario_widgets', 0);
        $this->assertDatabaseCount('scenarios', 1);
    }

    public function testNativeControlsShareConfigurationQueriesAndIsolatePreview(): void
    {
        $owner = \App\User::factory()->create();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $this->actingAs($owner);
        config(['plugins.preview' => true]);
        $widgets = new \Illuminate\Database\Eloquent\Collection();
        foreach ([\Tchoblond59\LaraLight\LaraLightPlugin::TYPE, \Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE] as $i => $type) {
            $sensor = Sensor::create(['name' => 'Window', 'node_address' => 3, 'sensor_address' => $i, 'device_type' => $type]);
            foreach (range(1, 2) as $copy) {
                $id = DB::table('widgets')->insertGetId(['name' => 'Card', 'dashboard_id' => $board, 'sensor_id' => $sensor->id]);
                $widgets->push(\App\Widget::with('sensor')->findOrFail($id));
            }
        }

        DB::enableQueryLog();
        $cards = app(\App\Dashboards\WidgetData::class)->collect($widgets);
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame(1, substr_count($queries, 'll_configs'));
        $this->assertSame(1, substr_count($queries, 'roller_shutter_configs'));
        $this->assertStringNotContainsString('sensor_states', $queries);
        $this->assertSame(['dimmer', 'dimmer', 'shutter', 'shutter'], $cards->pluck('component')->all());
        $this->assertSame(['level', 'mode'], array_column($cards[0]['actions'], 'id'));
        $light = "/dashboard/$board/widget/".$cards[0]['id'].'/action';
        $shutter = "/dashboard/$board/widget/".$cards[2]['id'].'/action';
        $this->postJson($light, ['action' => 'mode', 'mode' => 'auto'])->assertJsonPath('effects.0.mode', 'auto');
        $this->postJson($light, ['action' => 'mode', 'mode' => 'invalid'])->assertUnprocessable();
        $this->postJson($light, ['action' => 'level', 'value' => -1])->assertUnprocessable();
        $this->postJson($light, ['action' => 'level', 'value' => 0])->assertJsonPath('effects.0.value', 0);
        $this->postJson($shutter, ['action' => 'stop'])->assertOk()->assertJsonMissingPath('effects.0.value');
        $this->postJson($shutter, ['action' => 'open', 'value' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('ll_configs', 0);
        $this->assertDatabaseCount('roller_shutter_configs', 0);
    }

    public function testNativePluginReceivesTheRequestedSensor(): void
    {
        config(['plugins.providers' => [ExamplePlugin::class]]);
        app()->forgetInstance(PluginManager::class);
        $sensor = new Sensor(['id' => 42, 'device_type' => 'example/light:light']);
        $device = app(DeviceRegistry::class)->resolve($sensor);
        $this->assertInstanceOf(ExampleDevice::class, $device);
        $this->assertSame('42', $device->id());
        $this->artisan('larahome:plugins:list')->expectsOutputToContain('example/light')->assertSuccessful();
    }

    public function testUnregisteredClassIsRejected(): void
    {
        $this->expectException(OutOfBoundsException::class);
        app(DeviceRegistry::class)->type(\App\User::class);
    }

    public function testDuplicatePluginIdsAreRejected(): void
    {
        $this->expectException(LogicException::class);
        new PluginManager(new ExamplePlugin(), new ExamplePlugin());
    }
}

final class ExamplePlugin implements PluginInterface
{
    public function definition(): PluginDefinition
    {
        return new PluginDefinition('example/light', 'Light');
    }

    public function devices(): array
    {
        return ['light' => ExampleDevice::class];
    }
}

final readonly class ExampleDevice implements DeviceInterface
{
    public function __construct(private Sensor $sensor) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }
}
