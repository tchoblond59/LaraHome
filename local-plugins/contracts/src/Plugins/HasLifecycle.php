<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Plugins;

interface HasLifecycle
{
    /** Repeated calls must be safe. */
    public function onEnable(): void;

    /** Preserve device data and configuration. */
    public function onDisable(): void;
}
