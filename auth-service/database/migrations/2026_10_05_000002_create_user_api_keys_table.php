<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BYOK-заглушка v2 (TICKET-023): таблица готова, шифрование/использование — v2.
        // TODO v2: encrypt secret_encrypted (cast encrypted), UI в настройках, usage в LlmProviderFactory.
        Schema::create('user_api_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('label', 60);
            $table->text('secret_encrypted');
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_api_keys');
    }
};
