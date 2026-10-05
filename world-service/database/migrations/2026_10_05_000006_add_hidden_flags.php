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
        // TICKET-023: скрытие контента по жалобам (порог REPORTS_HIDE_THRESHOLD)
        Schema::table('worlds', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false);
        });
        Schema::table('personas', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false);
        });
        // Комментарий ЗАЧЕМ: публичные выборки фильтруют скрытое без seq-сканов
        DB::statement('CREATE INDEX idx_worlds_hidden ON worlds(is_hidden) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX idx_personas_hidden ON personas(is_hidden) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::table('worlds', fn (Blueprint $table) => $table->dropColumn('is_hidden'));
        Schema::table('personas', fn (Blueprint $table) => $table->dropColumn('is_hidden'));
    }
};
