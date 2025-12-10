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
        Schema::create('evolutions', function (Blueprint $table) {
            $table->id();
            $table->string('parent_meme_id');
            $table->string('child_meme_id');
            $table->string('mutation_type')->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedBigInteger('created_at_ms');
            $table->timestamps();

            $table->foreign('parent_meme_id')
                ->references('id')
                ->on('memes')
                ->cascadeOnDelete();

            $table->foreign('child_meme_id')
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
        Schema::dropIfExists('evolutions');
    }
};
