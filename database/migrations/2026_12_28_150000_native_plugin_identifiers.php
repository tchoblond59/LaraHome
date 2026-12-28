<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = [
        'tchoblond59/laralight:light' => 'Tchoblond59\LaraLight\Models\LaraLight',
        'tchoblond59/ssrollershutter:shutter' => 'Tchoblond59\SSRollerShutter\Models\SSRollerShutter',
        'tchoblond59/sscompteur:meter' => 'Tchoblond59\SSCompteur\Models\SSCompteur',
        'tchoblond59/ssmotionsensor:motion' => 'Tchoblond59\SSMotionSensor\Models\SSMotionSensor',
        'tchoblond59/ssrelay:relay' => 'Tchoblond59\SSRelay\Models\SSRelay',
        'tchoblond59/sstemp:temperature' => 'Tchoblond59\SSTemp\Models\SSTemp',
        'tchoblond59/compteurcycle:counter' => 'UgoWarembourg\Compteurcycle\Models\CompteurCycle',
    ];
    private const OLD = 'ugowarembourg/compteurcycle';
    private const NEW = 'tchoblond59/compteurcycle';
    private const FIELDS = ['name', 'description', 'provider', 'widget_class_name', 'url'];

    private function type(string $value): string
    {
        foreach (self::TYPES as $key => $model) {
            if (strcasecmp(ltrim($value, '\\'), $model) === 0) {
                return $key;
            }
        }
        if (! preg_match('~^[a-z0-9_.-]+/[a-z0-9_.-]+:[a-zA-Z0-9_.-]+$~D', $value)) {
            throw new RuntimeException("Unknown sensor type [$value]. Map it before migrating.");
        }

        return $value === self::OLD.':counter' ? self::NEW.':counter' : $value;
    }

    public function up(): void
    {
        $sensors = DB::table('sensors')->pluck('classname', 'id');
        $types = $sensors->map(fn ($value) => $this->type($value));
        $plugins = DB::table('plugins')->get();
        $names = $plugins->pluck('composer_name')->map(fn ($name) => strtolower($name) === self::OLD ? self::NEW : strtolower($name));
        if ($names->duplicates()->isNotEmpty()) {
            throw new RuntimeException('Resolve duplicate plugin names before migrating.');
        }

        Schema::create('plugin_migration_backup', function (Blueprint $table) {
            $table->string('entry')->primary();
            $table->text('payload');
        });
        foreach ($plugins as $plugin) {
            DB::table('plugin_migration_backup')->insert(['entry' => "plugin:$plugin->id", 'payload' => json_encode($plugin, JSON_THROW_ON_ERROR)]);
        }
        foreach ($sensors as $id => $value) {
            DB::table('plugin_migration_backup')->insert(['entry' => "sensor:$id", 'payload' => $value]);
            DB::table('sensors')->where('id', $id)->update(['classname' => $types[$id]]);
        }
        DB::table('plugins')->where('composer_name', self::OLD)->update(['composer_name' => self::NEW]);
        Schema::table('sensors', fn (Blueprint $table) => $table->renameColumn('classname', 'device_type'));
        Schema::table('plugins', function (Blueprint $table) {
            $table->json('settings')->nullable();
            $table->unique('composer_name');
            $table->dropColumn(self::FIELDS);
        });
    }

    public function down(): void
    {
        if (DB::table('plugins')->whereNotNull('settings')->exists()) {
            throw new RuntimeException('Export and clear plugin settings before rollback.');
        }
        $backup = DB::table('plugin_migration_backup')->pluck('payload', 'entry');
        Schema::table('plugins', function (Blueprint $table) {
            $table->dropUnique(['composer_name']);
            $table->dropColumn('settings');
            foreach (self::FIELDS as $field) {
                $field === 'description' ? $table->text($field)->nullable() : $table->string($field)->default('');
            }
        });
        foreach (DB::table('plugins')->get() as $plugin) {
            $old = json_decode($backup["plugin:$plugin->id"] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            $name = $plugin->composer_name === self::NEW ? self::OLD : $plugin->composer_name;
            DB::table('plugins')->where('id', $plugin->id)->update(
                array_intersect_key($old, array_flip([...self::FIELDS, 'composer_name'])) + ['composer_name' => $name, 'name' => $name]
            );
        }
        foreach (DB::table('sensors')->pluck('device_type', 'id') as $id => $type) {
            $old = $backup["sensor:$id"] ?? null;
            $value = $old !== null && $this->type($old) === $type ? $old : (self::TYPES[$type] ?? $type);
            DB::table('sensors')->where('id', $id)->update(['device_type' => $value]);
        }
        Schema::table('sensors', fn (Blueprint $table) => $table->renameColumn('device_type', 'classname'));
        Schema::drop('plugin_migration_backup');
    }
};
