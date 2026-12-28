<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PostPackageInstall extends Command
{
    protected $signature = 'package_event:install';

    protected $description = 'Discover installed plugins without activating them';

    public function handle(): int
    {
        return $this->call('larahome:plugins:discover');
    }
}
