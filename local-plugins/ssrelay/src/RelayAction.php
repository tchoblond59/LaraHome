<?php

namespace Tchoblond59\SSRelay;

use LaraHome\Contracts\Actions\ActionInterface;
use LaraHome\Contracts\Capabilities\Switchable;
use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\CommandResult;

final readonly class RelayAction implements ActionInterface
{
    public function __construct(private Switchable $relay, private bool $on) {}

    public function definition(): ActionDefinition
    {
        return $this->on ? new ActionDefinition('on', 'Allumer') : new ActionDefinition('off', 'Éteindre');
    }

    public function execute(array $parameters = []): CommandResult
    {
        $this->definition()->validate($parameters);

        return $this->on ? $this->relay->turnOn() : $this->relay->turnOff();
    }
}
