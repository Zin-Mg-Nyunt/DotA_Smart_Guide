<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Feedback keeps the target code and a context snapshot instead of a
     * foreign key to knowledge rows, so it survives every dota:import.
     */
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_type', 16);
            $table->string('target_code', 64);
            $table->string('type', 16);
            $table->text('comment');
            $table->json('context')->nullable();
            $table->string('status', 16)->default('new');
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['target_type', 'target_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
