<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Enums;

enum ParameterType: string
{
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Number = 'number';
    case Text = 'string';
}
