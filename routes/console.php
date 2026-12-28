<?php

use Illuminate\Foundation\Inspiring;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

Artisan::command('larahome:plugins:list', function (\App\Plugins\PluginManager $plugins) {
    $rows = [];
    foreach ($plugins->all() as $id => $plugin) {
        $rows[] = [$id, $plugin->definition()->name, implode(', ', array_keys($plugin->devices()))];
    }
    $this->table(['Package', 'Name', 'Device types'], $rows);
})->describe('List registered LaraHome plugins and their device types');

Artisan::command('larahome:plugins:discover', function (\App\Plugins\PluginManager $plugins) {
    $this->info('Nouveaux plugins détectés · '.$plugins->discover());
})->describe('Register installed plugins without changing existing activation settings');
