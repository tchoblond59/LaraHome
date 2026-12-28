<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'messages_history' => ['created_at', 'id'],
        'messages_sensor_history' => ['node_address', 'sensor_address', 'created_at'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $columns) {
            if (! Schema::hasIndex('messages', $columns)) {
                Schema::table('messages', fn (Blueprint $table) => $table->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::INDEXES) as $name) {
            if (Schema::hasIndex('messages', $name)) {
                Schema::table('messages', fn (Blueprint $table) => $table->dropIndex($name));
            }
        }
    }
};
