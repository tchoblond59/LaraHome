<?php

namespace App\Messages;

use App\Message;
use App\Plugin;
use App\Plugins\PluginManager;
use App\Sensor;
use Illuminate\Support\Facades\Log;
use LaraHome\Contracts\Messages\MessageFrame;
use LaraHome\Contracts\Messages\MessageMatch;
use LaraHome\Contracts\Plugins\ProvidesMessageDescriptions;
use Throwable;

final readonly class MessageDescriptionResolver
{
    public function __construct(private PluginManager $plugins) {}

    /** @param list<Message> $messages */
    public function describe(array $messages): void
    {
        if (!$messages) {
            return;
        }

        $sensors = Sensor::whereIn('node_address', array_unique(array_column($messages, 'node_address')))
            ->orderBy('id')->get(['node_address', 'sensor_address', 'device_type', 'name'])
            ->keyBy(fn (Sensor $s) => "$s->node_address/$s->sensor_address");
        $enabled = Plugin::where('enable', true)->pluck('composer_name')->flip()->all();
        $providers = array_intersect_key($this->plugins->all(), $enabled);

        foreach ($messages as $message) {
            $sensor = $sensors->get("$message->node_address/$message->sensor_address");
            $frame = new MessageFrame(
                (int) $message->node_address, (int) $message->sensor_address,
                (int) $message->command, (int) $message->type, (int) $message->ack,
                (string) $message->value, $sensor?->device_type, $sensor?->name
            );
            $message->setAttribute('description', $this->resolve($frame, $providers));
        }
    }

    private function resolve(MessageFrame $frame, array $providers): array
    {
        $matches = [];
        $severity = 0;
        foreach ($providers as $id => $plugin) {
            if (!$plugin instanceof ProvidesMessageDescriptions) {
                continue;
            }

            try {
                $description = $plugin->describeMessage($frame);
                if (!$description || $description->match === MessageMatch::Native) {
                    continue;
                }
                $associated = str_starts_with($frame->deviceType ?? '', $id.':');
                if ($description->match === MessageMatch::AssociatedSensor && !$associated) {
                    continue;
                }

                $matches[] = [
                    'id' => $id,
                    'plugin' => $plugin->definition()->name,
                    'title' => $description->title,
                    'icon' => $description->icon,
                    'severity' => $description->severity->value,
                    'priority' => $description->match->value,
                    'associated' => $associated,
                ];
                $severity = max($severity, $description->severity->value);
            } catch (Throwable $error) {
                Log::warning('Message description failed', ['plugin' => $id, 'error' => $error::class]);
            }
        }

        usort($matches, static fn ($a, $b) => $b['priority'] <=> $a['priority']
            ?: $b['associated'] <=> $a['associated'] ?: strcmp($a['id'], $b['id']));
        $ambiguous = isset($matches[1]) && $matches[0]['priority'] === $matches[1]['priority']
            && $matches[0]['associated'] === $matches[1]['associated'];

        $matches[] = [
            'id' => 'larahome', 'plugin' => 'LaraHome', 'priority' => 0, 'severity' => 0, 'icon' => 'info',
            'title' => match ($frame->command) {
                0 => 'Présentation du périphérique',
                1 => match ($frame->type) {
                    47 => 'Message texte',
                    3 => is_numeric($frame->value) ? "Pourcentage de {$frame->value} %" : 'Pourcentage',
                    default => 'Valeur transmise',
                },
                2 => 'Demande de valeur',
                3 => 'Message interne',
                4 => 'Flux de données',
                default => 'Trame MySensors',
            },
        ];

        return ['sensor' => $frame->sensorName, 'severity' => $severity, 'ambiguous' => $ambiguous, 'matches' => $matches];
    }
}
