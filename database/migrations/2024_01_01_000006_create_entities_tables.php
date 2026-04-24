<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bot_id');
            $table->string('name', 50);
            $table->string('slug', 50);
            $table->text('description')->nullable();
            $table->enum('entity_type', ['system', 'custom'])->default('custom');
            $table->string('regex_pattern', 500)->nullable();
            $table->json('enum_values')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('bot_id')->references('id')->on('bots')->onDelete('cascade');
            $table->unique(['bot_id', 'slug']);
            $table->index('bot_id');
        });

        Schema::create('entity_extractions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('entity_id');
            $table->string('value', 255);
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->unsignedInteger('start_pos')->nullable();
            $table->unsignedInteger('end_pos')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('message_id')->references('id')->on('messages')->onDelete('cascade');
            $table->foreign('entity_id')->references('id')->on('entities')->onDelete('cascade');

            $table->index('message_id');
            $table->index('entity_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_extractions');
        Schema::dropIfExists('entities');
    }
};