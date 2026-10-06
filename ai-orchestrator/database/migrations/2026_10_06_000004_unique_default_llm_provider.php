<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ровно один дефолтный LLM-провайдер (TICKET-088): partial unique + предварительная дедупликация.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'UPDATE llm_providers SET is_default = false
             WHERE is_default = true
               AND id <> (SELECT id FROM llm_providers WHERE is_default = true ORDER BY id DESC LIMIT 1)'
        );

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uniq_llm_providers_default ON llm_providers(is_default) WHERE is_default = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uniq_llm_providers_default');
    }
};
