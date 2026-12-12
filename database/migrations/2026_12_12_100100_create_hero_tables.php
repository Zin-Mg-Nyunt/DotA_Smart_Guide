<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('heroes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('hero_code', 8);
            $table->string('name');
            $table->string('faction', 16)->nullable();
            $table->json('aliases');
            $table->string('primary_attribute', 3);
            $table->string('attack_type', 8);
            $table->json('base_stats');
            $table->json('derived_stats')->nullable();
            $table->json('profile')->nullable();
            $table->json('traits')->nullable();
            $table->json('roles')->nullable();
            $table->json('explanation')->nullable();
            $table->json('matchup_summary')->nullable();
            $table->string('icon_path')->nullable();
            $table->string('icon_source', 32)->nullable();

            $table->unique(['game_version_id', 'hero_code']);
            $table->index(['game_version_id', 'name']);
        });

        Schema::create('abilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('ability_code', 8);
            $table->string('name')->nullable();
            $table->unsignedTinyInteger('required_level')->nullable();
            $table->unsignedTinyInteger('max_level')->nullable();
            $table->json('static')->nullable();
            $table->json('text')->nullable();
            $table->json('per_level')->nullable();
            $table->json('labelled_values')->nullable();
            $table->string('status', 64)->nullable();
            $table->json('status_detail')->nullable();

            $table->unique(['game_version_id', 'ability_code']);
        });

        Schema::create('hero_abilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hero_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ability_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('slot_position');
            $table->unsignedTinyInteger('required_level')->nullable();
            $table->unsignedTinyInteger('max_level')->nullable();
            $table->unsignedTinyInteger('level_skip')->nullable();
            $table->json('behavior')->nullable();

            $table->unique(['hero_id', 'slot_position']);
        });

        Schema::create('hero_knowledge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('hero_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('data');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_knowledge');
        Schema::dropIfExists('hero_abilities');
        Schema::dropIfExists('abilities');
        Schema::dropIfExists('heroes');
    }
};
