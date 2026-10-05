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
        Schema::create('prompt_templates', function (Blueprint $table): void {
            $table->id();
            // owner_id NULL = системный пресет, доступный всем
            $table->bigInteger('owner_id')->nullable();
            $table->string('name', 120);
            $table->text('system_prompt_body');
            $table->decimal('temperature', 3, 2)->default(0.80);
            $table->decimal('top_p', 3, 2)->default(1.00);
            $table->integer('max_tokens')->default(1024);
            $table->string('model', 60)->default('gpt-4o-mini');
            $table->jsonb('few_shot_examples')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });

        // Диапазоны параметров генерации — CHECK в БД + Rule в FormRequest (двойная защита)
        DB::statement('ALTER TABLE prompt_templates ADD CONSTRAINT templates_temperature_check CHECK (temperature BETWEEN 0 AND 2)');
        DB::statement('ALTER TABLE prompt_templates ADD CONSTRAINT templates_top_p_check CHECK (top_p BETWEEN 0 AND 1)');
        DB::statement('ALTER TABLE prompt_templates ADD CONSTRAINT templates_max_tokens_check CHECK (max_tokens BETWEEN 128 AND 8000)');
        DB::statement('CREATE INDEX idx_templates_owner ON prompt_templates(owner_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_templates');
    }
};
