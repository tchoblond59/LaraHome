<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use InvalidArgumentException;
use LaraHome\Contracts\Enums\ParameterType;

final readonly class ActionParameter
{
    public function __construct(
        public ParameterType $type,
        public bool $required = true,
        public int|float|null $min = null,
        public int|float|null $max = null,
    ) {
        foreach ([$min, $max] as $bound) {
            if ($bound === null) {
                continue;
            }
            if (!is_finite($bound) || !in_array($type, [ParameterType::Integer, ParameterType::Number], true)
                || ($type === ParameterType::Integer && !is_int($bound))) {
                throw new InvalidArgumentException('Invalid numeric bound.');
            }
        }
        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException('Minimum exceeds maximum.');
        }
    }

    public function accepts(mixed $value): bool
    {
        $valid = match ($this->type) {
            ParameterType::Boolean => is_bool($value),
            ParameterType::Integer => is_int($value),
            ParameterType::Number => is_int($value) || (is_float($value) && is_finite($value)),
            ParameterType::Text => is_string($value),
        };

        return $valid && ($this->min === null || $value >= $this->min)
            && ($this->max === null || $value <= $this->max);
    }
}
