<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Data;

use InvalidArgumentException;

final readonly class PluginDefinition
{
    public function __construct(
        public string $id,
        public string $name,
        public string $description = '',
    ) {
        if (trim($id) === '' || trim($name) === '') {
            throw new InvalidArgumentException('Plugin ID and name must not be blank.');
        }
    }
}
