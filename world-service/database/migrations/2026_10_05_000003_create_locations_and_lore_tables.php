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
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('world_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description');
            $table->string('image_url', 500)->nullable();
            $table->text('entry_condition')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_start')->default(false);
            $table->jsonb('meta')->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();

            $table->unique(['world_id', 'slug']);
        });
        // Комментарий ЗАЧЕМ: порядок локаций в правой панели читается в скоупе живого мира
        DB::statement('CREATE INDEX idx_locations_world_sort ON locations(world_id, sort_order) WHERE deleted_at IS NULL');

        Schema::create('world_lore_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('world_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('content');
            $table->boolean('enabled')->default(true);
            // v2-поля ST World Info (см. RESEARCH.md §4): constant/probability/insertion order
            $table->boolean('always_on')->default(false);
            $table->decimal('probability', 4, 3)->default(1.0);
            $table->integer('sort_order')->default(0);
            $table->integer('priority')->default(0);
            // Заглушка v2: inclusion groups. Логику не пишем (TODO v2).
            $table->string('group_label', 50)->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });
        DB::statement("ALTER TABLE world_lore_entries ADD COLUMN keywords TEXT[] NOT NULL DEFAULT '{}'");
        DB::statement('ALTER TABLE world_lore_entries ADD CONSTRAINT lore_probability_check CHECK (probability BETWEEN 0 AND 1)');
        DB::statement('CREATE INDEX idx_lore_world ON world_lore_entries(world_id) WHERE deleted_at IS NULL AND enabled = true');
    }

    public function down(): void
    {
        Schema::dropIfExists('world_lore_entries');
        Schema::dropIfExists('locations');
    }
};
