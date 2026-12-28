<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NativeMigrationTest extends TestCase
{

    public function testIdentifiersAndSettingsSurviveUpgradeAndRollback(): void
    {
        $this->artisan("migrate", ["--force" => true])->assertSuccessful();
        $migration = require database_path('migrations/2026_12_28_150000_native_plugin_identifiers.php');
        $migration->down();
        $old = '\\UgoWarembourg\Compteurcycle\Models\CompteurCycle';
        $id = DB::table('sensors')->insertGetId(['name' => 'Door', 'node_address' => 3, 'sensor_address' => 1, 'classname' => $old]);
        $plugin = DB::table('plugins')->insertGetId([
            'name' => 'Cycles', 'description' => 'Original', 'composer_name' => 'ugowarembourg/compteurcycle',
            'provider' => 'OldProvider', 'widget_class_name' => $old, 'url' => '', 'enable' => true,
        ]);
        $migration->up();
        $this->assertDatabaseHas('sensors', ['id' => $id, 'device_type' => 'tchoblond59/compteurcycle:counter']);
        $this->assertDatabaseHas('plugins', ['id' => $plugin, 'composer_name' => 'tchoblond59/compteurcycle', 'enable' => true]);
        DB::table('plugins')->where('id', $plugin)->update(['enable' => false]);
        $migration->down();
        $this->assertDatabaseHas('sensors', ['id' => $id, 'classname' => $old]);
        $this->assertDatabaseHas('plugins', ['id' => $plugin, 'provider' => 'OldProvider', 'enable' => false]);
        $migration->up();
    }
}
