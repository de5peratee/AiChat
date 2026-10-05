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
        // Задел под монетизацию (TICKET-023): баланс + журнал движений
        Schema::create('credit_balances', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->integer('balance')->default(0);
            $table->timestamptz('updated_at')->useCurrent();
        });

        Schema::create('credits_ledger', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id');
            $table->integer('delta');
            $table->string('reason', 100);
            $table->string('ref_type', 50)->nullable();
            $table->bigInteger('ref_id')->nullable();
            $table->integer('balance_after');
            $table->timestamptz('created_at')->useCurrent();
        });
        // Комментарий ЗАЧЕМ: usage-аналитика и аудит списаний по юзеру
        DB::statement('CREATE INDEX idx_credits_user_created ON credits_ledger(user_id, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('credits_ledger');
        Schema::dropIfExists('credit_balances');
    }
};
