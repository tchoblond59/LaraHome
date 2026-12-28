<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use InvalidArgumentException;
use JsonSerializable;

final readonly class ActionDefinition implements JsonSerializable
{
    /** @param array<string, ActionParameter> $parameters */
    public function __construct(
        public string $id,
        public string $name,
        public array $parameters = [],
    ) {
        if (trim($id) === '' || trim($name) === '') {
            throw new InvalidArgumentException('Action ID and name must not be blank.');
        }
        foreach ($parameters as $key => $parameter) {
            if (!is_string($key) || trim($key) === '' || !$parameter instanceof ActionParameter) {
                throw new InvalidArgumentException('Expected named action parameters.');
            }
        }
    }

    public function validate(array $input): void
    {
        foreach ($input as $key => $value) {
            if (!isset($this->parameters[$key]) || !$this->parameters[$key]->accepts($value)) {
                throw new InvalidArgumentException("Unknown or invalid parameter: $key");
            }
        }
        foreach ($this->parameters as $key => $parameter) {
            if ($parameter->required && !array_key_exists($key, $input)) {
                throw new InvalidArgumentException("Missing parameter: $key");
            }
        }
    }

    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'parameters' => (object) $this->parameters];
    }
}
