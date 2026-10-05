<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activity', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id')->nullable();
            $table->string('user_name', 100)->default('system');
            $table->string('action', 30);
            $table->string('subject_type', 100)->nullable();
            $table->bigInteger('subject_id')->nullable();
            $table->string('description', 255);
            $table->jsonb('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamptz('created_at')->useCurrent();

            $table->index(['created_at']);
            $table->index(['action']);
            $table->index(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity');
    }
};
