<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Widgets;

use LaraHome\Contracts\Plugins\PluginInterface;

interface ProvidesWidgets extends PluginInterface
{
    /** @return list<WidgetInterface> */
    public function widgets(): array;
}
