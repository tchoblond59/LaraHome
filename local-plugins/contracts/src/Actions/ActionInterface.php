<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Actions;

use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\CommandResult;

interface ActionInterface
{
    public function definition(): ActionDefinition;

    /** @param array<string, bool|int|float|string> $parameters Validated by the host. */
    public function execute(array $parameters = []): CommandResult;
}
