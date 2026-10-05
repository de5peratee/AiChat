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
        // Перенесено из TICKET-009 (chat-share): таблица появилась здесь,
        // когда chats уже существует (FK-зависимость).
        Schema::create('chat_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->char('share_token', 32)->unique();
            $table->bigInteger('created_by');
            $table->timestamptz('expires_at')->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });
        DB::statement('CREATE INDEX idx_chat_shares_chat ON chat_shares(chat_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_shares');
    }
};
