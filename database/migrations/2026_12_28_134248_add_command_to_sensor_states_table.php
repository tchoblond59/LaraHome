<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sensor_states', 'command')) {
            $this->changeKey(true);
        }

        // The existing SET trigger omits command and therefore keeps writing command 1.
        $sqlite = DB::getDriverName() === 'sqlite';
        $write = 'INSERT INTO sensor_states (node_address, sensor_address, command, type, message_id, value, received_at) ';
        $condition = 'NEW.command = 3 AND NEW.sensor_address = 255 AND NEW.type = 0';
        $values = 'VALUES (NEW.node_address, 255, 3, 0, NEW.id, NEW.value, NEW.created_at)';
        $merge = $sqlite ? <<<'SQL'
            ON CONFLICT (node_address, sensor_address, command, type) DO UPDATE SET
                value = excluded.value, message_id = excluded.message_id, received_at = excluded.received_at
            WHERE excluded.received_at > received_at
               OR (received_at IS NULL AND excluded.received_at IS NOT NULL)
               OR (excluded.received_at IS received_at AND excluded.message_id > message_id)
            SQL : $this->mysqlMerge();

        DB::unprepared('DROP TRIGGER IF EXISTS messages_after_insert_battery');
        $header = 'CREATE TRIGGER messages_after_insert_battery AFTER INSERT ON messages ';
        DB::unprepared($sqlite
            ? "{$header}WHEN {$condition} BEGIN {$write}{$values} {$merge}; END"
            : "{$header}FOR EACH ROW BEGIN IF {$condition} THEN {$write}{$values} {$merge}; END IF; END");

        // One scan for historical nodes, then indexed lookups. A live reading always wins over older data.
        $battery = DB::table('messages')->where('sensor_address', 255)->where('command', 3)->where('type', 0);
        foreach ((clone $battery)->distinct()->pluck('node_address') as $node) {
            $row = (clone $battery)->where('node_address', $node)
                ->select('node_address', 'sensor_address', 'command', 'type', 'id', 'value', 'created_at')
                ->latest()->latest('id')->limit(1);
            DB::statement($write.$row->toSql().' '.$merge, $row->getBindings());
        }
    }

    private function mysqlMerge(): string
    {
        $newer = '(VALUES(received_at) > sensor_states.received_at
            OR (sensor_states.received_at IS NULL AND VALUES(received_at) IS NOT NULL)
            OR (VALUES(received_at) <=> sensor_states.received_at AND VALUES(message_id) > sensor_states.message_id))';

        return "ON DUPLICATE KEY UPDATE
            value = IF($newer, VALUES(value), sensor_states.value),
            message_id = IF($newer, VALUES(message_id), sensor_states.message_id),
            received_at = IF($newer, VALUES(received_at), sensor_states.received_at)";
    }

    private function changeKey(bool $add): void
    {
        $old = 'node_address, sensor_address, type';
        $new = 'node_address, sensor_address, command, type';
        $key = $add ? $new : $old;
        if (DB::getDriverName() !== 'sqlite') {
            $operation = $add ? 'ADD COLUMN command TINYINT UNSIGNED NOT NULL DEFAULT 1' : 'DROP COLUMN command';
            DB::statement("ALTER TABLE sensor_states DROP PRIMARY KEY, {$operation}, ADD PRIMARY KEY ({$key})");

            return;
        }

        // SQLite requires rebuilding both the primary key and the SET trigger's conflict target.
        $sql = DB::table('sqlite_master')->where('name', 'messages_after_insert_state')->value('sql');
        DB::unprepared('DROP TRIGGER messages_after_insert_state');
        $column = $add ? 'command INTEGER NOT NULL DEFAULT 1,' : '';
        DB::statement("CREATE TABLE new_sensor_states (
            node_address INTEGER NOT NULL, sensor_address INTEGER NOT NULL, type INTEGER NOT NULL,
            {$column} message_id INTEGER NOT NULL, value VARCHAR NOT NULL, received_at DATETIME,
            PRIMARY KEY ({$key}))");
        $columns = $old.', message_id, value, received_at';
        DB::statement("INSERT INTO new_sensor_states ({$columns}) SELECT {$columns} FROM sensor_states");
        Schema::drop('sensor_states');
        Schema::rename('new_sensor_states', 'sensor_states');
        $previous = $add ? $old : $new;
        DB::unprepared(str_replace("ON CONFLICT ({$previous})", "ON CONFLICT ({$key})", $sql));
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS messages_after_insert_battery');
        DB::table('sensor_states')->where('command', 3)->delete();
        $this->changeKey(false);
    }
};
