<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Plugins;

/** Optional migration metadata for installations using historical device identifiers. */
interface HasDeviceAliases extends PluginInterface
{
    /** @return array<string, string> Historical name => local device type. */
    public function deviceAliases(): array;
}
