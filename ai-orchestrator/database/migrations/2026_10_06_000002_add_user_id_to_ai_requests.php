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
        // Атрибуция расходов по пользователю/плану (TICKET-031)
        Schema::table('ai_requests', function (Blueprint $table): void {
            $table->bigInteger('user_id')->nullable()->after('message_id');
        });

        DB::statement('CREATE INDEX idx_aireq_user_created ON ai_requests(user_id, created_at DESC)');
    }

    public function down(): void
    {
        Schema::table('ai_requests', function (Blueprint $table): void {
            $table->dropColumn('user_id');
        });
    }
};
