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
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 255)->unique();
            $table->string('password', 255);
            $table->string('avatar_url', 500)->nullable();
            $table->string('plan', 10)->default('free');
            $table->boolean('age_confirmed')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            // TIMESTAMPTZ вместо timestamps(): единый стандарт времени проекта
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });
        // CITEXT для case-insensitive email (Blueprint не знает citext — правим типом вручную)
        DB::statement('ALTER TABLE users ALTER COLUMN email TYPE CITEXT USING email::CITEXT');
        // Enum-строкой + CHECK (не native PG-enum — лёгкие ролбэки), см. AI_WORKFLOW.md §7
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_plan_check CHECK (plan IN ('free','pro'))");

        Schema::create('user_personas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('details');
            $table->boolean('is_default')->default(false);
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            // Частичный индекс: default-персона ищется среди живых записей
            $table->index('user_id', 'idx_userpersonas_user');
        });

        Schema::create('activity_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->bigInteger('subject_id')->nullable();
            $table->jsonb('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamptz('created_at')->useCurrent();
            // Комментарий ЗАЧЕМ: лента активности админа и аудит register/login читаются по (user, время)
            $table->index(['user_id', 'created_at'], 'idx_activity_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');
        Schema::dropIfExists('user_personas');
        Schema::dropIfExists('users');
    }
};
