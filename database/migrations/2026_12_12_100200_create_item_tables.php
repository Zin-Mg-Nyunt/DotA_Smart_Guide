<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('item_code', 8);
            $table->string('name');
            $table->unsignedInteger('cost')->nullable();
            $table->string('kind', 8);
            $table->boolean('is_purchasable')->default(false);
            $table->boolean('is_standard')->default(true);
            $table->string('existence_status', 16)->default('OK');
            $table->json('stats')->nullable();
            $table->text('tooltip_en')->nullable();
            $table->json('explanation')->nullable();
            $table->json('guide')->nullable();
            $table->json('script_mechanics')->nullable();
            $table->json('object_data')->nullable();
            $table->json('sold_at')->nullable();
            $table->string('icon_path')->nullable();
            $table->string('icon_source', 32)->nullable();

            $table->unique(['game_version_id', 'item_code']);
            $table->index(['game_version_id', 'is_purchasable', 'name']);
        });

        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->string('shop_code', 8);
            $table->string('name');
            $table->json('data')->nullable();

            $table->unique(['game_version_id', 'shop_code']);
        });

        Schema::create('shop_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('slot');
            $table->string('status', 32)->nullable();

            $table->index(['shop_id', 'slot']);
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_version_id')->constrained();
            $table->foreignId('result_item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('scroll_item_id')->nullable()->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('scroll_cost')->nullable();
            $table->unsignedInteger('total_cost')->nullable();
            $table->string('status', 32);
            $table->text('status_note')->nullable();
            $table->string('source', 16);
            $table->json('detail')->nullable();
        });

        Schema::create('recipe_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('component_name');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedTinyInteger('alt_group')->nullable();
            $table->unsignedTinyInteger('position');

            $table->index(['recipe_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_components');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('shop_items');
        Schema::dropIfExists('shops');
        Schema::dropIfExists('items');
    }
};
