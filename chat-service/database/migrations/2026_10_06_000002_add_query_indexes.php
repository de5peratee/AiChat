<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Индексы под реальные запросы (TICKET-088):
 * админ-ленты flagged/reports, поиск ветки/вариантов, локации и embeddings.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS idx_moderations_chat ON moderations(chat_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_moderations_action ON moderations(action)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_reports_status ON reports(status)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_messages_parent ON messages(parent_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_messages_superseded ON messages(superseded_by)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_loc_events_message ON location_events(message_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_mem_emb_chat ON memory_embeddings(chat_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_moderations_chat');
        DB::statement('DROP INDEX IF EXISTS idx_moderations_action');
        DB::statement('DROP INDEX IF EXISTS idx_reports_status');
        DB::statement('DROP INDEX IF EXISTS idx_messages_parent');
        DB::statement('DROP INDEX IF EXISTS idx_messages_superseded');
        DB::statement('DROP INDEX IF EXISTS idx_loc_events_message');
        DB::statement('DROP INDEX IF EXISTS idx_mem_emb_chat');
    }
};
