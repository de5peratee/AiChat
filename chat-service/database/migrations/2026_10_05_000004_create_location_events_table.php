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
        // Таймлайн перемещений героя — данные киллер-фичи (TICKET-016)
        Schema::create('location_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('from_location_id')->nullable();
            $table->bigInteger('to_location_id')->nullable();
            $table->string('trigger', 10)->default('ai');
            $table->decimal('confidence', 4, 3)->nullable();
            $table->string('reason', 500)->nullable();
            $table->bigInteger('message_id')->nullable();
            $table->timestamptz('created_at')->useCurrent();
        });

        DB::statement("ALTER TABLE location_events ADD CONSTRAINT location_events_trigger_check CHECK (trigger IN ('ai','manual','system'))");
        // Комментарий ЗАЧЕМ: timeline правой панели читает события чата по времени
        DB::statement('CREATE INDEX idx_locev_chat_created ON location_events(chat_id, created_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('location_events');
    }
};
