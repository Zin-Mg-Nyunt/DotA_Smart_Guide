<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abilities', function (Blueprint $table) {
            $table->string('icon_path')->nullable();
            $table->string('icon_source', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('abilities', function (Blueprint $table) {
            $table->dropColumn(['icon_path', 'icon_source']);
        });
    }
};
