<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * chats_count не может быть отрицательным (TICKET-088): clamp + CHECK.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('UPDATE worlds SET chats_count = 0 WHERE chats_count < 0');

        DB::statement('ALTER TABLE worlds DROP CONSTRAINT IF EXISTS worlds_chats_count_nonneg');
        DB::statement('ALTER TABLE worlds ADD CONSTRAINT worlds_chats_count_nonneg CHECK (chats_count >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE worlds DROP CONSTRAINT IF EXISTS worlds_chats_count_nonneg');
    }
};
