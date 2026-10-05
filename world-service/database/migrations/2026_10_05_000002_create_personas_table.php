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
        Schema::create('personas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('world_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('tagline', 80)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->text('description')->nullable();
            $table->text('personality');
            $table->string('speaking_style', 255)->default('нейтральный');
            $table->text('backstory')->nullable();
            $table->text('relationships')->nullable();
            $table->text('behavioral_rules')->nullable();
            $table->text('definition');
            $table->jsonb('dialogue_examples')->nullable();
            $table->jsonb('greetings');
            $table->string('voice_notes', 255)->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });

        // Питч строго ≤500 символов (трейлер, а не FAQ)
        DB::statement('ALTER TABLE personas ADD CONSTRAINT personas_description_check CHECK (description IS NULL OR char_length(description) <= 500)');
        DB::statement("ALTER TABLE personas ADD COLUMN tags TEXT[] NOT NULL DEFAULT '{}'");
        DB::statement("ALTER TABLE personas ALTER COLUMN greetings SET DEFAULT '[]'::jsonb");
        // Комментарий ЗАЧЕМ: персоны всегда читаются в скоупе живого мира
        DB::statement('CREATE INDEX idx_personas_world ON personas(world_id) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
