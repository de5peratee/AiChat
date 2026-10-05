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
        // Реестр LLM-провайдеров (TICKET-025): токены шифруются, включение/выключение и дефолт — рантайм,
        // без правок env и рестарта. Секрет хранится только здесь (ai_db) и не покидает сервис.
        Schema::create('llm_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('driver', 40);
            $table->string('base_url', 255)->nullable();
            $table->text('api_key_encrypted')->nullable();
            $table->jsonb('models')->default('[]');
            $table->string('default_model', 60)->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('timeout')->default(60);
            $table->jsonb('meta')->default('{}');
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->nullable();
        });

        // Драйвер — только реализованные контрактом (LlmProviderFactory::DRIVERS), иначе запись бессмысленна
        DB::statement("ALTER TABLE llm_providers ADD CONSTRAINT llm_providers_driver_check CHECK (driver IN ('openai','openai_compatible','ollama','fake'))");
        // Комментарий ЗАЧЕМ: выборка включённых/дефолтного на каждом LLM-запросе (кешируется, но всё же)
        DB::statement('CREATE INDEX idx_llm_providers_enabled ON llm_providers(is_enabled, is_default)');
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_providers');
    }
};
