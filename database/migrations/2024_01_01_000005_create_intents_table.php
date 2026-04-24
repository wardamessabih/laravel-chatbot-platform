<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->text('description')->nullable();
            $table->json('training_phrases');
            $table->text('response_template');
            $table->enum('response_type', ['text', 'buttons', 'carousel', 'image', 'file', 'custom'])->default('text');
            $table->json('response_data')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->tinyInteger('priority')->unsigned()->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_context')->default(false);
            $table->unsignedBigInteger('fallback_intent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->foreign('parent_id')->references('id')->on('intents')->onDelete('set null');
            $table->foreign('fallback_intent_id')->references('id')->on('intents')->onDelete('set null');

            $table->unique(['bot_id', 'slug']);
            $table->index('bot_id');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intents');
    }
};