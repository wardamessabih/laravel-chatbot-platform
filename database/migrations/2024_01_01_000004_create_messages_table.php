<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chat_id');
            $table->enum('sender_type', ['user', 'bot', 'agent', 'system']);
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->enum('message_type', ['text', 'image', 'file', 'audio', 'video', 'location', 'buttons', 'carousel'])->default('text');
            $table->text('content');
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('intent_id')->nullable();
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('chat_id')->references('id')->on('chats')->onDelete('cascade');
            $table->foreign('sender_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('intent_id')->references('id')->on('intents')->onDelete('set null');

            $table->index('chat_id');
            $table->index('sender_type');
            $table->index('created_at');
            $table->index('intent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};