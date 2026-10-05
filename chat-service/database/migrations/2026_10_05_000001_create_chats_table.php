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
        Schema::create('chats', function (Blueprint $table): void {
            $table->id();
            // Кросс-сервисные ссылки: BIGINT без FK (world/persona/template живут в world-service)
            $table->bigInteger('user_id');
            $table->bigInteger('world_id');
            $table->bigInteger('persona_id')->nullable();
            $table->bigInteger('prompt_template_id')->nullable();
            $table->string('title', 150)->default('Новый чат');
            $table->bigInteger('current_location_id')->nullable();
            $table->jsonb('prompt_snapshot')->default('{}');
            $table->text('summary')->nullable();
            $table->bigInteger('summary_upto_message_id')->nullable();
            $table->jsonb('settings')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->timestamptz('last_message_at')->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });
        // Комментарий ЗАЧЕМ: сайдбар читает «мои чаты» по pinned+last_message_at
        DB::statement('CREATE INDEX idx_chats_user_last ON chats(user_id, last_message_at DESC) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX idx_chats_world ON chats(world_id)');
        DB::statement('CREATE INDEX idx_chats_user_pinned_archived ON chats(user_id, is_pinned, is_archived)');
    }

    public function down(): void
    {
        Schema::dropIfExists('chats');
    }
};
