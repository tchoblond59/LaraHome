<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonSerializable;

/** Last observed values, independent of pending commands. */
final readonly class DeviceState implements JsonSerializable
{
    /** @param array<string, bool|int|float|string|null> $state */
    public function __construct(
        public string $deviceId,
        public array $state,
        public ?bool $available = null,
        public ?DateTimeImmutable $lastSeen = null,
    ) {
        if (trim($deviceId) === '') {
            throw new InvalidArgumentException('Device ID must not be blank.');
        }
        foreach ($state as $key => $value) {
            if (!is_string($key) || trim($key) === '' || ($value !== null && !is_scalar($value))) {
                throw new InvalidArgumentException('Expected named scalar or null state values.');
            }
        }
        json_encode([$deviceId, $state], JSON_THROW_ON_ERROR);
    }

    public function jsonSerialize(): array
    {
        return [
            'deviceId' => $this->deviceId,
            'state' => (object) $this->state,
            'available' => $this->available,
            'lastSeen' => $this->lastSeen?->format(DATE_RFC3339_EXTENDED),
        ];
    }
}
