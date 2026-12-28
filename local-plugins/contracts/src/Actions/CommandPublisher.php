<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Actions;

use LaraHome\Contracts\Data\CommandResult;

/** Transport adapter bound to one device. */
interface CommandPublisher
{
    /** @param array<string, bool|int|float|string> $parameters */
    public function publish(string $action, array $parameters = []): CommandResult;
}
