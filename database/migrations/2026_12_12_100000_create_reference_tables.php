<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_versions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('label', 64);
            $table->boolean('is_default')->default(false);
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('dataset_imports', function (Blueprint $table) {
            $table->id();
            $table->string('manifest_built_at', 32)->nullable();
            $table->char('manifest_sha256', 64)->nullable();
            $table->unsignedInteger('files')->default(0);
            $table->json('versions');
            $table->string('status', 16)->index();
            $table->json('counts')->nullable();
            $table->json('warnings')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('source_code', 16)->unique();
            $table->text('title');
            $table->string('url', 2048)->nullable();
            $table->string('era', 128)->nullable();
            $table->text('notes')->nullable();
            $table->json('data')->nullable();
        });

        Schema::create('engine_configs', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('data');
        });

        Schema::create('version_changes', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 16);
            $table->string('entity_code', 64);
            $table->string('entity_name')->nullable();
            $table->string('status', 32);
            $table->json('detail')->nullable();

            $table->index(['entity_type', 'entity_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('version_changes');
        Schema::dropIfExists('engine_configs');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('dataset_imports');
        Schema::dropIfExists('game_versions');
    }
};
