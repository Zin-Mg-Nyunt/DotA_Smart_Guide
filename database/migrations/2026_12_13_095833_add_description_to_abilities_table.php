<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('abilities', function (Blueprint $table) {
            $table->json('description')->nullable();
            $table->string('translation_status', 32)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('abilities', function (Blueprint $table) {
            $table->dropColumn(['description', 'translation_status']);
        });
    }
};
