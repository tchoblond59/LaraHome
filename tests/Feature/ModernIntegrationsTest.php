<?php

namespace Tests\Feature;

use App\Message;
use App\Mqtt\MSMessage;
use App\Mqtt\MqttSender;
use App\Sensor;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Contracts\MqttClient;
use Tchoblond59\LaraLight\Models\LaraLightConfig;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tchoblond59\SSTemp\Models\SSTempConfig;
use Tchoblond59\SSTemp\Models\SSTempEmail;
use Tests\TestCase;

class ModernIntegrationsTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testCycleCounterPublishesWithoutReadingHistory(): void
    {
        config(['plugins.preview' => false, 'mqtt.topic' => 'test']);
        $mqtt = $this->mock(MqttClient::class);
        $mqtt->shouldReceive('connect')->times(5);
        $mqtt->shouldReceive('disconnect')->times(5);
        foreach ([201 => '20', 199 => '50', 200 => '2', 208 => '1', 204 => '12'] as $type => $payload) {
            $mqtt->shouldReceive('publish')->once()->with("test/3/4/2/0/$type", $payload, 0, false);
        }
        $owner = User::factory()->create();
        $board = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
        $sensor = Sensor::create(['node_address' => 3, 'sensor_address' => 4, 'name' => 'Door', 'device_type' => \Tchoblond59\CompteurCycle\CompteurCyclePlugin::TYPE]);
        DB::table('widgets')->insert(['dashboard_id' => $board, 'sensor_id' => $sensor->id, 'name' => 'Door']);
        $id = DB::table('compteur_cycle_configs')->insertGetId(['sensor_id' => $sensor->id, 'commentaire' => 'Door']);
        $this->actingAs(User::factory()->create())->post("/widget/commande/$id", ['action' => 208])->assertForbidden();
        DB::enableQueryLog();
        $this->actingAs($owner)->post("/widget/infos/$id", [
            'tempsouv' => 20, 'intervalcycle' => 50, 'nberreur' => 2, 'commentaire' => 'Door',
        ])->assertRedirect();
        $this->post("/widget/commande/$id", ['action' => 208])->assertRedirect();
        \Tchoblond59\CompteurCycle\CycleCounter::findOrFail($sensor->id)->sendCycle(12);
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $this->assertStringNotContainsString('messages', $queries);
    }

    public function testTemperatureAlertsKeepThirtyMinuteCooldownAndRenderMail()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-22 12:00:00'));
        $sensor = Sensor::create(['node_address' => 12, 'sensor_address' => 3, 'name' => 'Test temperature', 'device_type' => \Tchoblond59\SSTemp\SSTempPlugin::TYPE]);
        $message = new Message();
        $message->forceFill(['node_address' => 12, 'sensor_address' => 3, 'command' => 1, 'ack' => 0, 'type' => 0, 'value' => '35']);
        $message->save();
        $settings = new SSTempConfig();
        $settings->forceFill(['sensor_id' => $sensor->id, 'limit' => 30, 'last_send' => Carbon::now()->subMinutes(31)]);
        $settings->save();
        $email = new SSTempEmail();
        $email->forceFill(['sstemp_config_id' => $settings->id, 'email' => 'alerts@example.test']);
        $email->save();
        config(['mail.default' => 'array', 'mail.mailers.array' => ['transport' => 'array'], 'mail.from.address' => 'larahome@example.test']);
        $this->assertInstanceOf(Carbon::class, $settings->fresh()->last_send);
        $settings->fresh()->sendAlert();
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $mail = $messages->first()->getOriginalMessage();
        $this->assertSame('alerts@example.test', $mail->getTo()[0]->getAddress());
        $this->assertSame('Alerte sonde température!', $mail->getSubject());
        $this->assertStringContainsString('35°C', $mail->getHtmlBody());
        $settings->fresh()->sendAlert();
        $this->assertCount(1, Mail::mailer()->getSymfonyTransport()->messages());
        Carbon::setTestNow(Carbon::now()->addMinutes(30));
        $settings->fresh()->sendAlert();
        $this->assertCount(2, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function testAutomaticLightShutdownHonoursElapsedTime()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-22 12:00:00'));
        config(['plugins.preview' => false, 'mqtt.topic' => 'test']);
        $mqtt = $this->mock(MqttClient::class);
        $mqtt->shouldReceive('connect')->once();
        $mqtt->shouldReceive('publish')->once()->with('test/31/1/1/1/3', '0', 0, false);
        $mqtt->shouldReceive('disconnect')->once();
        $expiredId = null;
        foreach ([31, 29, null] as $minutes) {
            $sensor = Sensor::create(['node_address' => $minutes ?? 99, 'sensor_address' => 1, 'name' => 'Test light', 'device_type' => \Tchoblond59\LaraLight\LaraLightPlugin::TYPE]);
            $settings = new LaraLightConfig();
            $settings->forceFill(['relay_id' => $sensor->id, 'mode' => 'auto', 'state' => 1, 'delay' => 30, 'on_since' => $minutes === null ? null : Carbon::now()->subMinutes($minutes)]);
            $settings->save();
            if ($minutes === null) {
                $this->assertNull($settings->fresh()->on_since);
            } else {
                $this->assertInstanceOf(Carbon::class, $settings->fresh()->on_since);
            }
            if ($minutes === 31) {
                $expiredId = $sensor->id;
            }
        }
        $this->artisan('laralight:auto_switch_off')->assertExitCode(0);
        $this->assertSame(0, (int) LaraLightConfig::where('sensor_id', $expiredId)->value('state'));
    }

    public function testMqttPublisherKeepsWireTopicPayloadAndDisconnects()
    {
        config(['mqtt.topic' => 'migration']);
        $mqtt = Mockery::mock(MqttClient::class);
        $mqtt->shouldReceive('connect')->once()->with(Mockery::type(ConnectionSettings::class), true);
        $mqtt->shouldReceive('publish')->once()->with('migration/12/3/1/1/2', '1', 0, false);
        $mqtt->shouldReceive('disconnect')->once();
        $this->app->instance(MqttClient::class, $mqtt);
        $message = new MSMessage(0);
        $message->set(12, 3, 'V_STATUS', 1);
        $message->setMessage('1');
        MqttSender::sendMessage($message);
        $this->assertTrue(true);
    }
}
