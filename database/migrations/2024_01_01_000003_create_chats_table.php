<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('session_id', 100);
            $table->enum('status', ['active', 'closed', 'waiting', 'escalated'])->default('active');
            $table->enum('channel', ['web', 'whatsapp', 'telegram', 'facebook', 'api'])->default('web');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_message_at')->useCurrent()->useCurrentOnUpdate();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->tinyInteger('rating')->unsigned()->nullable();
            $table->text('rating_comment')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');

            $table->index('bot_id');
            $table->index('user_id');
            $table->index('session_id');
            $table->index('status');
            $table->index('deleted_at');
            $table->index('last_message_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chats');
    }
};