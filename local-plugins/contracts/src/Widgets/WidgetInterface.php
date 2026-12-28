<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Widgets;

use LaraHome\Contracts\Data\WidgetDefinition;

interface WidgetInterface
{
    public function definition(): WidgetDefinition;
}
