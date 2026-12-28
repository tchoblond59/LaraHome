<?php

namespace Tests\Feature;

use App\Dashboards\WidgetData;
use App\Devices\DeviceRegistry;
use App\Devices\LegacyDevice;
use App\Events\MSMessageEvent;
use App\Mqtt\MSMessage;
use App\Plugins\CompteurCycle\CompteurCyclePlugin;
use App\Plugins\PluginManager;
use App\Sensor;
use App\User;
use App\Widget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpMqtt\Client\Contracts\MqttClient;
use Tchoblond59\SSCompteur\Models\SSCompteur;
use Tchoblond59\SSCompteur\SSCompteurPlugin;
use Tests\TestCase;
use UgoWarembourg\Compteurcycle\Models\CompteurCycle;

class CounterPluginTest extends TestCase
{
    use RefreshDatabase;

    private function frame(int $type, string $value, int $child = 1): void
    {
        $message = new MSMessage();
        $message->fromScratch(42, $child, 1, 0, $type);
        $message->setMessage($value);
        event(new MSMessageEvent($message));
    }

    private function widget(string $type, int $child = 1): Widget
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withoutVite();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $user->id]);
        $sensor = Sensor::create(['node_address' => 42, 'sensor_address' => $child, 'name' => 'Test', 'classname' => $type]);
        $id = DB::table('widgets')->insertGetId(['dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => 'Test']);

        return Widget::with('sensor')->findOrFail($id);
    }

    public function testEveryInstalledPluginUsesNativeDevices(): void
    {
        $registry = app(DeviceRegistry::class);
        $this->assertSame([], config('plugins.legacy'));
        $this->assertCount(7, app(PluginManager::class)->all());
        foreach (app(PluginManager::class)->all() as $id => $plugin) {
            foreach ($plugin->devices() as $kind => $class) {
                $sensor = new Sensor(['id' => 1, 'classname' => "$id:$kind"]);
                $this->assertNotInstanceOf(LegacyDevice::class, $registry->resolve($sensor));
                $this->assertSame($kind, $registry->widget($sensor->classname)->id);
            }
        }
        $this->assertNull(app()->getProvider(\UgoWarembourg\Compteurcycle\CompteurcycleServiceProvider::class));
    }

    public function testEnergyIsAggregatedOncePerMonthAndChild(): void
    {
        $this->travelTo(now()->startOfYear()->addMonths(5)->addDay());
        $first = $this->widget('\\'.SSCompteur::class);
        $second = $this->widget(SSCompteurPlugin::TYPE, 2);
        $this->frame(18, '1.25');
        $this->frame(18, '3', 2);
        $this->frame(18, 'bad');
        $this->frame(17, '100');
        $this->assertDatabaseCount('sscompteur_history', 2);
        DB::table('sscompteur_history')->insert(['sensor_id' => $second->sensor_id, 'kwh' => 9, 'prix' => 1, 'created_at' => now()->subMonth()]);
        DB::enableQueryLog();
        $cards = app(WidgetData::class)->collect(collect([$first, $second, $first]));
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertSame(1, substr_count($queries, 'sscompteur_history'));
        $this->assertSame([1.25, 3.0, 1.25], $cards->pluck('value')->all());
        $this->get($cards[1]['settings'])->assertOk()->assertViewHas('page', fn ($page) => count($page['props']['history']) === 2);
        $this->get($cards[0]['settings'])->assertForbidden();
    }

    public function testCycleSettingsAndFeedbackAreScopedAndIdempotent(): void
    {
        config(['plugins.preview' => true]);
        $this->mock(MqttClient::class)->shouldNotReceive('connect');
        $widget = $this->widget(CompteurCyclePlugin::TYPE);
        $url = "/widgets/cycles/$widget->id";
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('compteur_cycle_configs', 0);
        $this->post("$url/config")->assertRedirect();
        $this->post("$url/config")->assertRedirect();
        $this->assertDatabaseCount('compteur_cycle_configs', 1);
        $config = DB::table('compteur_cycle_configs')->first();
        $this->frame(203, '7');
        $this->frame(203, '2');
        $this->frame(203, 'x');
        $this->frame(100, '1');
        $this->frame(27, '1');
        $this->assertDatabaseCount('compteur_cycle_erreurs', 1);
        $card = app(WidgetData::class)->collect(collect([$widget]))->first();
        $this->assertSame(9.0, $card['value']);
        $this->assertSame('Ouverte', $card['description']);
        $this->assertSame(['start', 'stop', 'restart'], array_column($card['actions'], 'id'));
        $this->get("/widget/infos/$config->id")->assertOk();
        $this->postJson("/widget/commande/$config->id", ['action' => 'start'])->assertForbidden();
        $path = "/dashboard/$widget->dashboard_id/widget/$widget->id/action";
        $this->postJson($path, ['action' => 'restart'])->assertJsonPath('status', 'simulated');
        app(PluginManager::class)->discover();
        $this->frame(203, '17');
        $this->assertDatabaseHas('compteur_cycle_configs', ['nb_cycles' => 9]);
        $this->postJson($path, ['action' => 'start'])->assertForbidden();
        $this->get($url)->assertForbidden();
    }

    public function testCycleCommandsAndResyncKeepTheOriginalWireProtocol(): void
    {
        config(['plugins.preview' => false, 'mqtt.topic' => 'test']);
        $widget = $this->widget('\\'.CompteurCycle::class);
        $id = DB::table('compteur_cycle_configs')->insertGetId(['sensor_id' => $widget->sensor_id, 'commentaire' => 'Door', 'nb_cycles' => 20]);
        $client = $this->mock(MqttClient::class);
        $client->shouldReceive('connect')->times(3);
        $client->shouldReceive('disconnect')->times(3);
        foreach ([209 => '1', 210 => '1', 204 => '22'] as $type => $value) {
            $client->shouldReceive('publish')->once()->ordered()->with("test/42/1/2/0/$type", $value, 0, false);
        }
        $this->postJson("/widget/commande/$id", ['action' => 'stop'])->assertRedirect();
        $path = "/dashboard/$widget->dashboard_id/widget/$widget->id/action";
        $this->postJson($path, ['action' => 'restart'])->assertJsonPath('status', 'sent');
        $this->postJson($path, ['action' => 'start', 'value' => 2])->assertUnprocessable();
        $this->frame(203, '2');
        $this->assertDatabaseHas('compteur_cycle_configs', ['nb_cycles' => 22]);
    }
}
