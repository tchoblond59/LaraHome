<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use InvalidArgumentException;
use LaraHome\Contracts\Enums\CommandStatus;

final readonly class CommandResult
{
    public function __construct(
        public string $id,
        public CommandStatus $status,
        public ?string $message = null,
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Command ID must not be blank.');
        }
    }
}
