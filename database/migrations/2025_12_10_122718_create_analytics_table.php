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
        Schema::create('analytics', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->string('meme_id')->nullable();
            $table->string('session_id')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_at_ms');
            $table->timestamps();

            $table->index('event_type');
            $table->index('created_at_ms');

            $table->foreign('meme_id')
                ->references('id')
                ->on('memes')
                ->nullOnDelete();

            $table->foreign('session_id')
                ->references('id')
                ->on('meme_sessions')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics');
    }
};
