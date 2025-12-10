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
        Schema::create('memes', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('session_id')->nullable()->index();
            $table->string('parent_id')->nullable()->index();
            $table->string('template_id');
            $table->string('template_name')->nullable();
            $table->text('caption');
            $table->text('alt_text')->nullable();
            $table->string('image_url')->nullable();
            $table->string('language', 10)->default('en');
            $table->string('tone', 32)->default('funny');
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('generation_time_ms')->nullable();
            $table->timestamps();

            $table->foreign('session_id')
                ->references('id')
                ->on('meme_sessions')
                ->nullOnDelete();

            $table->foreign('parent_id')
                ->references('id')
                ->on('memes')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('memes');
    }
};
