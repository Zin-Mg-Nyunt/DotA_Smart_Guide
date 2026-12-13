<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL's JSON type re-sorts object keys. The engine walks the threats of
 * ingame-rules.json in file order, so the config is kept as JSON text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engine_configs', function (Blueprint $table) {
            $table->longText('data')->change();
        });
    }

    public function down(): void
    {
        Schema::table('engine_configs', function (Blueprint $table) {
            $table->json('data')->change();
        });
    }
};
