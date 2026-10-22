<?php

// Run only against the disposable migration database, never production.
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'larahome_upgrade_test') {
    throw new RuntimeException('This fixture requires larahome_upgrade_test.');
}

if (($argv[1] ?? '') === 'seed') {
    $app->make(Illuminate\Contracts\Console\Kernel::class)->call('migrate', ['--force' => true]);
    $user = App\User::create(['name' => 'Upgrade fixture', 'email' => 'upgrade@example.test', 'password' => bcrypt('fixture-only')]);
    $role = Spatie\Permission\Models\Role::create(['name' => 'fixture-operator', 'guard_name' => 'web']);
    $user->assignRole($role);
    App\Sensor::create(['node_address' => 77, 'sensor_address' => 3, 'name' => 'Upgrade temperature', 'classname' => Tchoblond59\SSTemp\Models\SSTemp::class]);
    $scenario = new App\Scenario();
    $scenario->name = 'Preserved scenario';
    $scenario->save();
    $spotify = new App\SpotifyConfig();
    $spotify->access_token = 'fixture-access';
    $spotify->refresh_token = 'fixture-refresh';
    $spotify->save();
    echo "Laravel 5.7 fixture created.\n";
} else {
    $user = App\User::where('email', 'upgrade@example.test')->firstOrFail();
    if (!$user->hasRole('fixture-operator') || !Illuminate\Support\Facades\Hash::check('fixture-only', $user->password)) {
        throw new RuntimeException('User credentials or role changed.');
    }
    App\Sensor::where('node_address', 77)->where('sensor_address', 3)->firstOrFail();
    App\Scenario::where('name', 'Preserved scenario')->firstOrFail();
    $spotify = App\SpotifyConfig::firstOrFail();
    if ($spotify->access_token !== 'fixture-access' || $spotify->refresh_token !== 'fixture-refresh') {
        throw new RuntimeException('Spotify tokens changed.');
    }
    echo "Preserved: user, password, role, sensor, scenario and Spotify tokens.\n";
}
