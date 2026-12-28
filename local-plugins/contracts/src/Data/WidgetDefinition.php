<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use InvalidArgumentException;
use LaraHome\Contracts\Widgets\WidgetInterface;

final readonly class WidgetDefinition implements WidgetInterface
{
    /** Component and capability are public registry keys, never PHP class names. */
    public function __construct(
        public string $id,
        public string $name,
        public string $component,
        public ?string $capability = null,
    ) {
        foreach ([$id, $name, $component, $capability] as $value) {
            if ($value !== null && trim($value) === '') {
                throw new InvalidArgumentException('Widget fields must not be blank.');
            }
        }
    }

    public function definition(): self
    {
        return $this;
    }
}
