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
        Schema::create('shares', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('meme_id');
            $table->unsignedBigInteger('created_at_ms');
            $table->unsignedBigInteger('expires_at_ms')->nullable();
            $table->unsignedInteger('access_count')->default(0);
            $table->timestamps();

            $table->foreign('meme_id')
                ->references('id')
                ->on('memes')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shares');
    }
};
