<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_states', function (Blueprint $table) {
            $table->unsignedInteger('node_address');
            $table->unsignedInteger('sensor_address');
            $table->unsignedInteger('type');
            $table->primary(['node_address', 'sensor_address', 'type']);
            $table->unsignedInteger('message_id');
            $table->string('value', 255);
            $table->timestamp('received_at')->nullable();
        });

        try {
            // Install first so the previous MQTT worker and direct inserts are covered during backfill.
            $sqlite = DB::getDriverName() === 'sqlite';
            $write = 'INSERT INTO sensor_states (node_address, sensor_address, type, message_id, value, received_at) ';
            $new = 'NEW.node_address, NEW.sensor_address, NEW.type, NEW.id, NEW.value, NEW.created_at';
            $merge = $sqlite ? <<<'SQL'
                ON CONFLICT (node_address, sensor_address, type) DO UPDATE SET
                    value = excluded.value, message_id = excluded.message_id, received_at = excluded.received_at
                WHERE excluded.received_at > received_at
                   OR (received_at IS NULL AND excluded.received_at IS NOT NULL)
                   OR (excluded.received_at IS received_at AND excluded.message_id > message_id)
                SQL : $this->mysqlMerge();

            $header = 'CREATE TRIGGER messages_after_insert_state AFTER INSERT ON messages ';
            DB::unprepared($sqlite
                ? "{$header}WHEN NEW.command = 1 BEGIN {$write}VALUES ({$new}) {$merge}; END"
                : "{$header}FOR EACH ROW BEGIN IF NEW.command = 1 THEN {$write}VALUES ({$new}) {$merge}; END IF; END");

            // A plain SELECT avoids holding locks on the history during the full scan.
            $equals = $sqlite ? 'IS' : '<=>';
            $ids = DB::select(<<<SQL
                SELECT MAX(m.id) AS id
                FROM messages m
                JOIN (
                    SELECT node_address, sensor_address, type, MAX(created_at) AS latest
                    FROM messages WHERE command = 1
                    GROUP BY node_address, sensor_address, type
                ) last_reading
                  ON m.node_address = last_reading.node_address
                 AND m.sensor_address = last_reading.sensor_address
                 AND m.type = last_reading.type
                 AND m.created_at {$equals} last_reading.latest
                WHERE m.command = 1
                GROUP BY m.node_address, m.sensor_address, m.type
                SQL);

            foreach (array_chunk(array_column($ids, 'id'), 500) as $batch) {
                $rows = DB::table('messages')->select('node_address', 'sensor_address', 'type', 'id', 'value', 'created_at')
                    ->whereIn('id', $batch);
                DB::statement($write.$rows->toSql().' '.$merge, $rows->getBindings());
            }
        } catch (Throwable $error) {
            // MariaDB commits DDL even when the subsequent data migration fails.
            $this->down();
            throw $error;
        }
    }

    private function mysqlMerge(): string
    {
        // MySQL evaluates assignments left to right. Update the timestamp last.
        $newer = '(VALUES(received_at) > sensor_states.received_at
            OR (sensor_states.received_at IS NULL AND VALUES(received_at) IS NOT NULL)
            OR (VALUES(received_at) <=> sensor_states.received_at AND VALUES(message_id) > sensor_states.message_id))';

        return "ON DUPLICATE KEY UPDATE
            value = IF($newer, VALUES(value), sensor_states.value),
            message_id = IF($newer, VALUES(message_id), sensor_states.message_id),
            received_at = IF($newer, VALUES(received_at), sensor_states.received_at)";
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS messages_after_insert_state');
        Schema::dropIfExists('sensor_states');
    }
};
