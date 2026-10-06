<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ровно одна дефолтная персона пользователя (TICKET-088): partial unique + дедупликация.
 * Инвариант ранее держал только observer — теперь и БД.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'UPDATE user_personas SET is_default = false
             WHERE is_default = true
               AND id <> (SELECT id FROM user_personas p WHERE p.user_id = user_personas.user_id AND p.is_default = true ORDER BY id DESC LIMIT 1)'
        );

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uniq_user_personas_default ON user_personas(user_id) WHERE is_default = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uniq_user_personas_default');
    }
};
