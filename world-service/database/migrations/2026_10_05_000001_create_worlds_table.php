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
        Schema::create('worlds', function (Blueprint $table): void {
            $table->id();
            // Кросс-сервисная связь: FK нет, владелец проверяется через auth-service/gateway
            $table->bigInteger('owner_id');
            $table->string('title', 150);
            $table->string('tagline', 120)->nullable();
            $table->string('genre', 20);
            $table->text('description');
            $table->text('rules')->nullable();
            $table->string('tone', 30)->default('epic');
            $table->text('system_prompt');
            $table->string('cover_image_url', 500)->nullable();
            $table->string('visibility', 10)->default('private');
            $table->boolean('nsfw')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->integer('chats_count')->default(0);
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });

        // Enum-строкой + CHECK (не native PG-enum), см. AI_WORKFLOW.md §7
        DB::statement("ALTER TABLE worlds ADD CONSTRAINT worlds_genre_check CHECK (genre IN ('fantasy','scifi','cyberpunk','horror','romance','history','custom'))");
        DB::statement("ALTER TABLE worlds ADD CONSTRAINT worlds_visibility_check CHECK (visibility IN ('private','public','unlisted'))");

        // Жанровые теги-тропы (влияют на discovery): нативный массив + GIN
        DB::statement("ALTER TABLE worlds ADD COLUMN tags TEXT[] NOT NULL DEFAULT '{}'");

        // Полнотекст по витрине мира: title + tagline + description + tags.
        // GENERATED-колонка невозможна (array_to_string/to_tsvector не immutable в этом образе),
        // поэтому обычная колонка + триггер — классика Postgres-FTS.
        DB::statement('ALTER TABLE worlds ADD COLUMN search_tsv TSVECTOR');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION worlds_search_tsv_trigger() RETURNS trigger AS $$
            BEGIN
                NEW.search_tsv := to_tsvector('english',
                    coalesce(NEW.title, '') || ' ' ||
                    coalesce(NEW.tagline, '') || ' ' ||
                    coalesce(NEW.description, '') || ' ' ||
                    array_to_string(NEW.tags, ' '));
                RETURN NEW;
            END
            $$ LANGUAGE plpgsql
            SQL);
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_worlds_search_tsv
            BEFORE INSERT OR UPDATE OF title, tagline, description, tags ON worlds
            FOR EACH ROW EXECUTE FUNCTION worlds_search_tsv_trigger()
            SQL);

        DB::statement('CREATE INDEX idx_worlds_owner ON worlds(owner_id)');
        // Комментарий ЗАЧЕМ: каталог public-миров читается только живыми записями по (visibility, genre)
        DB::statement('CREATE INDEX idx_worlds_vis_genre ON worlds(visibility, genre) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX idx_worlds_search ON worlds USING GIN (search_tsv)');
        DB::statement('CREATE INDEX idx_worlds_tags ON worlds USING GIN (tags)');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trg_worlds_search_tsv ON worlds');
        DB::statement('DROP FUNCTION IF EXISTS worlds_search_tsv_trigger()');
        Schema::dropIfExists('worlds');
    }
};
