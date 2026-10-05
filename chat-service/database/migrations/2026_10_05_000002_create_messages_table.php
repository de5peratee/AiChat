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
        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);
            $table->text('content');
            $table->integer('tokens_in')->default(0);
            $table->integer('tokens_out')->default(0);
            $table->string('model_used', 60)->nullable();
            $table->char('client_message_id', 36)->unique();
            $table->string('status', 12)->default('done');
            $table->bigInteger('parent_id')->nullable();
            $table->integer('variant_index')->default(0);
            $table->smallInteger('rating')->nullable();
            $table->text('error')->nullable();
            $table->bigInteger('superseded_by')->nullable();
            $table->timestamptz('created_at')->useCurrent();
            $table->timestamptz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });

        DB::statement("ALTER TABLE messages ADD CONSTRAINT messages_role_check CHECK (role IN ('user','assistant','system'))");
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_content_check CHECK (char_length(content) BETWEEN 1 AND 8000)');
        DB::statement("ALTER TABLE messages ADD CONSTRAINT messages_status_check CHECK (status IN ('sending','streaming','partial','done','failed','superseded'))");
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_rating_check CHECK (rating IS NULL OR rating IN (-1,1))');
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_parent_fk FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE SET NULL');

        DB::statement('CREATE INDEX idx_messages_chat_id ON messages(chat_id, id)');
        DB::statement('CREATE INDEX idx_messages_chat_created ON messages(chat_id, created_at)');
        DB::statement('CREATE INDEX idx_messages_variants ON messages(chat_id, parent_id, variant_index)');
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
