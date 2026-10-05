<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ручной слой памяти: факты ≤500 символов, ≤30 на чат (Janitor chat memory box + C.AI pins)
        Schema::create('chat_memory_pins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->string('content', 500);
            $table->bigInteger('created_by');
            $table->boolean('is_ai')->default(false);
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });
        DB::statement('CREATE INDEX idx_pins_chat ON chat_memory_pins(chat_id)');

        // Заглушка под векторную память v2 (RESEARCH.md §5): миграция есть, заполнения в MVP нет.
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        Schema::create('memory_embeddings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->text('chunk');
            $table->timestamptz('created_at')->useCurrent();
        });
        // TODO v2: RAG-поиск по истории (pgvector в образе уже есть)
        DB::statement('ALTER TABLE memory_embeddings ADD COLUMN embedding vector(1536) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('memory_embeddings');
        Schema::dropIfExists('chat_memory_pins');
    }
};
