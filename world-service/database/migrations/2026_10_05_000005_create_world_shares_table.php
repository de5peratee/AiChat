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
        Schema::create('world_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('world_id')->constrained()->cascadeOnDelete();
            $table->char('share_token', 32)->unique();
            $table->string('permission', 10)->default('view');
            $table->bigInteger('created_by');
            $table->timestamptz('expires_at')->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });

        DB::statement("ALTER TABLE world_shares ADD CONSTRAINT world_shares_permission_check CHECK (permission IN ('view','fork'))");
        // Комментарий ЗАЧЕМ: отзыв/перевыпуск ссылки ищет все шары мира
        DB::statement('CREATE INDEX idx_shares_world ON world_shares(world_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('world_shares');
    }
};
