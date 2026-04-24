<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_contexts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chat_id');
            $table->string('context_key', 100);
            $table->json('context_value');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('chat_id')->references('id')->on('chats')->onDelete('cascade');
            $table->unique(['chat_id', 'context_key']);
            $table->index('chat_id');
            $table->index('expires_at');
        });

        Schema::create('chatbot_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id')->nullable();
            $table->unsignedBigInteger('chat_id')->nullable();
            $table->enum('level', ['debug', 'info', 'warning', 'error'])->default('info');
            $table->string('event_type', 50)->nullable();
            $table->text('message')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('bot_id');
            $table->index('chat_id');
            $table->index('level');
            $table->index('created_at');
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->string('name', 100);
            $table->string('key_hash', 255);
            $table->json('permissions')->nullable();
            $table->unsignedInteger('rate_limit')->default(100);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('bot_id');
            $table->index('key_hash');
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->string('name', 100);
            $table->string('url', 500);
            $table->json('events');
            $table->string('secret_key', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->tinyInteger('retry_count')->unsigned()->default(3);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('bot_id');
        });

        Schema::create('analytics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->date('date');
            $table->tinyInteger('hour')->nullable();
            $table->string('metric_type', 50);
            $table->unsignedBigInteger('metric_value');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->unique(['bot_id', 'date', 'hour', 'metric_type'], 'uk_date_hour_metric');
            $table->index('bot_id');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('chatbot_logs');
        Schema::dropIfExists('conversation_contexts');
    }
};