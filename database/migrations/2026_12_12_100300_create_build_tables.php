<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_builds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('hero_id')->constrained()->cascadeOnDelete();
            $table->string('phase', 8);
            $table->unsignedTinyInteger('position');
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('source', 16);
            $table->string('knowledge_status', 32)->nullable();
            $table->text('reason')->nullable();
            $table->string('ref')->nullable();

            $table->index(['hero_id', 'phase', 'position']);
        });

        Schema::create('hero_build_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('hero_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('data');
        });

        Schema::create('hero_matchups', function (Blueprint $table) {
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('hero_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opponent_id')->constrained('heroes')->cascadeOnDelete();
            $table->decimal('score', 4, 1);
            $table->string('label', 32);
            $table->string('basis', 32);
            $table->json('detail')->nullable();

            $table->primary(['game_version_id', 'hero_id', 'opponent_id']);
        });

        Schema::create('situational_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('threat', 32);
            $table->string('claim_code', 64);
            $table->string('status', 32)->nullable();
            $table->json('answer_items');
            $table->json('hooks')->nullable();
            $table->json('detail')->nullable();

            $table->unique(['game_version_id', 'claim_code']);
        });

        Schema::create('item_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('hero_groups')->nullable();
            $table->json('recommended_for')->nullable();
            $table->json('advised_against_for')->nullable();
            $table->json('phase_counts')->nullable();
        });

        Schema::create('mechanics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('key', 32);
            $table->json('data');

            $table->unique(['game_version_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mechanics');
        Schema::dropIfExists('item_usage');
        Schema::dropIfExists('situational_rules');
        Schema::dropIfExists('hero_matchups');
        Schema::dropIfExists('hero_build_claims');
        Schema::dropIfExists('hero_builds');
    }
};
