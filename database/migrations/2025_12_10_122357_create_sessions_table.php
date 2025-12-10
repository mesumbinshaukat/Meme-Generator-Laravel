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
        Schema::create('meme_sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('created_at_ms');
            $table->unsignedBigInteger('last_active_ms');
            $table->string('user_agent')->nullable();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meme_sessions');
    }
};
