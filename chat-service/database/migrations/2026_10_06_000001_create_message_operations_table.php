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
        // Гарантированные операции над сообщениями (TICKET-028): regenerate/fork/delete
        // выполняются в очереди, статус наблюдаем, повторный POST идемпотентен по operation_id.
        Schema::create('message_operations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('operation_id')->unique();
            $table->bigInteger('chat_id');
            $table->bigInteger('message_id')->nullable();
            $table->string('type', 20);
            $table->string('status', 20)->default('queued');
            $table->jsonb('payload')->default('{}');
            $table->jsonb('result')->nullable();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->nullable();
        });

        DB::statement("ALTER TABLE message_operations ADD CONSTRAINT message_operations_type_check CHECK (type IN ('regenerate','fork','delete'))");
        DB::statement("ALTER TABLE message_operations ADD CONSTRAINT message_operations_status_check CHECK (status IN ('queued','running','done','failed'))");
        // Комментарий ЗАЧЕМ: список активных/последних операций чата для UI и отладки
        DB::statement('CREATE INDEX idx_msg_ops_chat ON message_operations(chat_id, id DESC)');
        DB::statement('CREATE INDEX idx_msg_ops_status ON message_operations(status)');
    }

    public function down(): void
    {
        Schema::dropIfExists('message_operations');
    }
};
