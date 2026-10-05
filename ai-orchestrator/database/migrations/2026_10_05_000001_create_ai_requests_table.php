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
        // Лог каждого LLM-вызова: биллинг, наблюдаемость, отладка провайдеров (TICKET-014)
        Schema::create('ai_requests', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('chat_id')->nullable();
            $table->bigInteger('message_id')->nullable();
            $table->string('provider', 20);
            $table->string('model', 60);
            $table->string('purpose', 20);
            $table->integer('tokens_in')->default(0);
            $table->integer('tokens_out')->default(0);
            $table->integer('latency_ms')->default(0);
            $table->string('status', 10)->default('ok');
            $table->text('error')->nullable();
            $table->timestamptz('created_at')->useCurrent();
        });

        DB::statement("ALTER TABLE ai_requests ADD CONSTRAINT ai_requests_purpose_check CHECK (purpose IN ('reply','detect_location','summary','moderation','image','rename'))");
        DB::statement("ALTER TABLE ai_requests ADD CONSTRAINT ai_requests_status_check CHECK (status IN ('ok','error','fallback'))");
        // Комментарий ЗАЧЕМ: usage-аналитика по дням (023) и разбор инцидентов по чату
        DB::statement('CREATE INDEX idx_aireq_chat_created ON ai_requests(chat_id, created_at DESC)');
        DB::statement('CREATE INDEX idx_aireq_purpose_created ON ai_requests(purpose, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_requests');
    }
};
