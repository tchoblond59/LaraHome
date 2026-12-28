<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('widgets', function (Blueprint $table) {
            $table->unsignedInteger('position')->nullable();
            $table->unsignedTinyInteger('width')->default(1);
            $table->unsignedTinyInteger('height')->default(1);
            $table->string('icon', 32)->nullable();
            $table->char('color', 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('widgets', function (Blueprint $table) {
            $table->dropColumn(['position', 'width', 'height', 'icon', 'color']);
        });
    }
};
