<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Слаги реестра провайдеров допускают 40 символов, а ai_requests.provider был varchar(20) —
     * запись лога падала с "value too long" для длинного слага (TICKET-078).
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE ai_requests ALTER COLUMN provider TYPE VARCHAR(60)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ai_requests ALTER COLUMN provider TYPE VARCHAR(20)');
    }
};
