<?php

namespace Tests\Feature;

use App\Message;
use App\Messages\MessageDescriptionResolver;
use App\Plugin;
use App\Plugins\PluginManager;
use App\Sensor;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Messages\MessageDescription;
use LaraHome\Contracts\Messages\MessageFrame;
use LaraHome\Contracts\Messages\MessageMatch;
use LaraHome\Contracts\Messages\Severity;
use LaraHome\Contracts\Plugins\ProvidesMessageDescriptions;
use Tests\TestCase;

class MessageDescriptionsTest extends TestCase
{
    use RefreshDatabase;

    private function provider(string $id, MessageMatch $match, Severity $severity = Severity::Info): ProvidesMessageDescriptions
    {
        Plugin::create(['composer_name' => $id, 'enable' => $id !== 'test/disabled']);

        return new class($id, $match, $severity) implements ProvidesMessageDescriptions {
            public function __construct(private string $id, private MessageMatch $match, private Severity $severity) {}

            public function definition(): PluginDefinition
            {
                return new PluginDefinition($this->id, $this->id);
            }

            public function devices(): array
            {
                return [];
            }

            public function describeMessage(MessageFrame $frame): ?MessageDescription
            {
                if ($this->id === 'test/broken') {
                    throw new \RuntimeException();
                }

                return new MessageDescription($this->id, $this->match, severity: $this->severity);
            }
        };
    }

    public function testTiesAreStableAndTheHighestSeveritySurvives(): void
    {
        $manager = new PluginManager(
            $this->provider('test/z', MessageMatch::Signature),
            $this->provider('test/a', MessageMatch::Signature),
            $this->provider('test/low', MessageMatch::Generic, Severity::Error),
            $this->provider('test/disabled', MessageMatch::Signature),
            $this->provider('test/broken', MessageMatch::Signature),
            $this->provider('test/unrelated', MessageMatch::AssociatedSensor),
        );
        $resolver = new MessageDescriptionResolver($manager);
        $row = (new Message)->forceFill(['node_address' => 1, 'sensor_address' => 2]);
        $resolver->describe([$row]);
        self::assertSame(['test/a', 'test/z', 'test/low', 'larahome'], array_column($row->description['matches'], 'id'));
        self::assertTrue($row->description['ambiguous']);
        self::assertSame(2, $row->description['severity']);

        Sensor::create(['node_address' => 1, 'sensor_address' => 2, 'name' => 'Test', 'device_type' => 'test/z:light']);
        $resolver->describe([$row]);
        self::assertSame('test/z', $row->description['matches'][0]['id']);
        self::assertFalse($row->description['ambiguous']);
    }

    public function testHistoryUsesTheAssociatedDeviceAndBatchesTheLookups(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        foreach (['laralight', 'ssrollershutter'] as $name) {
            Plugin::updateOrCreate(['composer_name' => 'tchoblond59/'.$name], ['enable' => true]);
        }
        Sensor::create(['node_address' => 1, 'sensor_address' => 2, 'name' => 'Salon', 'device_type' => 'tchoblond59/laralight:light']);
        $row = ['node_address' => 1, 'sensor_address' => 2, 'command' => 1, 'ack' => 0, 'type' => 3, 'value' => '75', 'created_at' => now()];
        DB::table('messages')->insert(array_fill(0, 50, $row));
        DB::enableQueryLog();
        $messages = $this->get('/message')->assertOk()->viewData('page')['props']['messages']['data'];
        $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'node_address') && str_contains($query['query'], 'sensors'));
        self::assertCount(1, $queries);
        self::assertCount(50, $messages);
        self::assertSame('Salon', $messages[0]['description']['sensor']);
        self::assertSame(['Luminosité à 75 %', 'Pourcentage de 75 %'], array_column($messages[0]['description']['matches'], 'title'));
        self::assertSame('75', $messages[0]['value']);
    }
}
