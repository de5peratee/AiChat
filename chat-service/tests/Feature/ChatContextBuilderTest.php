<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Services\ChatContextBuilder;
use App\Services\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ChatContextBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Cache::flush();
    }

    private function fakeSources(int $personaId = 7, bool $nsfw = false, bool $ageConfirmed = false): void
    {
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'nsfw' => $nsfw, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/personas/'.$personaId => Http::response(['data' => ['persona' => [
                'id' => $personaId, 'name' => 'Капитан Рейн', 'definition' => 'Ты — Капитан Рейн.', 'greetings' => ['Привет'],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => [
                ['id' => 21, 'name' => 'Таверна', 'description' => 'Тёплый свет', 'is_start' => true],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => [
                'entries' => [['id' => 1, 'title' => 'История таверны', 'content' => 'В подвале гудит сервер.']],
                'tokens' => 20,
            ]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса', 'age_confirmed' => $ageConfirmed],
                'persona' => ['name' => 'Странница', 'details' => 'Ищет древний сервер.'],
            ]]),
        ]);
    }

    private function chatWithSnapshot(): Chat
    {
        return Chat::factory()->create([
            'user_id' => 2,
            'world_id' => 5,
            'persona_id' => 7,
            'current_location_id' => 21,
            'prompt_snapshot' => [
                'version' => 1,
                'rendered_system' => 'СИСТЕМА: {{char}} ведёт {{user_name}} ({{current_date}}).',
                'source' => [],
                'params' => ['temperature' => 0.8, 'top_p' => 1.0, 'max_tokens' => 1024, 'model' => 'gpt-4o-mini'],
            ],
        ]);
    }

    public function test_resolves_placeholders_guard_lore_and_nudge(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();
        $user = Message::factory()->for($chat)->create(['content' => 'Иду в таверна']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Добро пожаловать']);

        $messages = app(ChatContextBuilder::class)->build($chat);

        $system = $messages[0]['content'];
        $this->assertStringContainsString('СИСТЕМА: Капитан Рейн ведёт Странница', $system);
        $this->assertStringContainsString('никогда не говорит и не действует за Странница', $system);
        $this->assertStringContainsString('Факты мира:', $system);
        $this->assertStringContainsString('История таверны', $system);

        $last = $messages[array_key_last($messages)];
        $this->assertSame('system', $last['role']);
        $this->assertStringContainsString('Текущая локация: Таверна', $last['content']);
        $this->assertStringContainsString('За Странница не говоришь', $last['content']);

        $roles = array_column($messages, 'role');
        $this->assertSame(['system', 'user', 'assistant', 'system'], $roles);
    }

    public function test_style_setting_changes_directive_and_adds_format_rule(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();
        $chat->update(['settings' => ['context' => ['style' => 'minimal']]]);

        $system = app(ChatContextBuilder::class)->build($chat)[0]['content'];

        $this->assertStringContainsString('Пиши коротко и по делу', $system);
        $this->assertStringContainsString('Формат ответа: markdown', $system);
        $this->assertStringContainsString('LaTeX', $system);
    }

    public function test_role_lock_present_and_nsfw_permission_only_when_allowed(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();

        // Обычный мир: запрет выхода из роли есть, разрешения 18+ — нет.
        $system = app(ChatContextBuilder::class)->build($chat)[0]['content'];
        $this->assertStringContainsString('Оставайся в роли', $system);
        $this->assertStringNotContainsString('Зрелые темы', $system);
    }

    public function test_nsfw_permission_added_for_confirmed_adult_in_nsfw_world(): void
    {
        $this->fakeSources(nsfw: true, ageConfirmed: true);
        $chat = $this->chatWithSnapshot();

        $system = app(ChatContextBuilder::class)->build($chat)[0]['content'];
        $this->assertStringContainsString('Зрелые темы', $system);
    }

    public function test_nsfw_permission_absent_without_age_confirmation(): void
    {
        $this->fakeSources(nsfw: true, ageConfirmed: false);
        $chat = $this->chatWithSnapshot();

        $system = app(ChatContextBuilder::class)->build($chat)[0]['content'];
        $this->assertStringNotContainsString('Зрелые темы', $system);
    }

    public function test_context_uses_selected_variant(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();
        $user = Message::factory()->for($chat)->create(['content' => 'Вопрос', 'parent_id' => null]);
        $v0 = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Выбранный ответ']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1, 'content' => 'Новый ответ']);

        app(MessageService::class)->activateVariant($v0);

        $history = array_values(array_filter(
            app(ChatContextBuilder::class)->build($chat),
            fn (array $m): bool => $m['role'] !== 'system',
        ));
        $contents = array_column($history, 'content');
        $this->assertContains('Выбранный ответ', $contents);
        $this->assertNotContains('Новый ответ', $contents);
    }

    public function test_trims_history_to_limit_but_keeps_summary(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();
        $chat->update(['summary' => 'Старая хроника событий.']);

        for ($i = 0; $i < 20; $i++) {
            $user = Message::factory()->for($chat)->create(['content' => "Вопрос {$i}"]);
            Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => "Ответ {$i}"]);
        }

        $messages = app(ChatContextBuilder::class)->build($chat);

        $history = array_filter($messages, fn (array $m): bool => $m['role'] !== 'system');
        $this->assertLessThanOrEqual(ChatContextBuilder::RECENT_LIMIT, count($history));
        $this->assertStringContainsString('Старая хроника событий', $messages[0]['content']);
        // Берутся последние сообщения
        $this->assertStringContainsString('Ответ 19', end($history)['content']);
    }

    public function test_up_to_message_limits_branch_for_regenerate(): void
    {
        $this->fakeSources();
        $chat = $this->chatWithSnapshot();
        $first = Message::factory()->for($chat)->create(['content' => 'Первый вопрос']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $first->id, 'variant_index' => 0, 'content' => 'Первый ответ']);
        $second = Message::factory()->for($chat)->create(['content' => 'Второй вопрос']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $second->id, 'variant_index' => 0, 'content' => 'Второй ответ']);

        $messages = app(ChatContextBuilder::class)->build($chat, $first->id);
        $history = array_filter($messages, fn (array $m): bool => $m['role'] !== 'system');

        // Регенерация ответа: контекст до user-сообщения включительно (старый ответ не попадает)
        $this->assertCount(1, $history);
        $this->assertStringContainsString('Первый вопрос', end($history)['content']);
    }
}
