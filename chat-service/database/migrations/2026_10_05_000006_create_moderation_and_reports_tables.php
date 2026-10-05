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
        // Журнал pre-check'ов модерации (TICKET-023)
        Schema::create('moderations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('message_id')->nullable();
            $table->string('flag', 20);
            $table->decimal('score', 4, 3)->default(0);
            $table->string('action', 10)->default('allow');
            $table->timestamptz('created_at')->useCurrent();
        });
        DB::statement("ALTER TABLE moderations ADD CONSTRAINT moderations_flag_check CHECK (flag IN ('hate','sexual','violence','self-harm','spam','other'))");
        DB::statement("ALTER TABLE moderations ADD CONSTRAINT moderations_action_check CHECK (action IN ('allow','warn','block'))");
        // Комментарий ЗАЧЕМ: админ-лента flagged и разбор инцидента по сообщению
        DB::statement('CREATE INDEX idx_mod_msg ON moderations(message_id)');
        DB::statement('CREATE INDEX idx_mod_created ON moderations(created_at DESC)');

        // Единая таблица жалоб (вместо двух БД — осознанное упрощение MVP, см. итог 023):
        // subject_id кросс-сервисный, world/persona скрываются через internal-вызов world-service
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('reporter_id');
            $table->string('subject_type', 10);
            $table->bigInteger('subject_id');
            $table->string('reason', 30);
            $table->string('details', 1000)->nullable();
            $table->string('status', 10)->default('open');
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
        });
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_subject_check CHECK (subject_type IN ('world','persona','chat','message'))");
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_reason_check CHECK (reason IN ('spam','abuse','illegal','nsfw_mislabeled','other'))");
        DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_status_check CHECK (status IN ('open','approved','rejected'))");
        DB::statement('CREATE INDEX idx_reports_subject ON reports(subject_type, subject_id, status)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('moderations');
    }
};
