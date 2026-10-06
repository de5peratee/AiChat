<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\GenerateAiReply;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Moderation;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class ModerationAndReportsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id, bool $admin = false): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => $admin ? '1' : '0'];
    }

    /** Полный сброс стабов (Http::fake дописывает правила, а не заменяет). */
    private function resetFakes(array $fakes): void
    {
        Http::swap(new HttpFactory);
        Http::fake($fakes);
    }

    private function fakeSources(bool $nsfw = false, bool $ageConfirmed = true, string $plan = 'free'): void
    {
        $this->resetFakes([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public', 'nsfw' => $nsfw,
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/hidden' => Http::response(['data' => ['is_hidden' => true]]),
            'http://world-service:8000/api/v1/internal/personas/7/hidden' => Http::response(['data' => ['is_hidden' => true]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса', 'plan' => $plan, 'age_confirmed' => $ageConfirmed],
                'persona' => null,
            ]]),
            'http://ai-orchestrator:8000/api/v1/internal/credits/spend' => Http::response(['data' => ['balance_after' => 999]]),
        ]);
    }

    private function send(int $chatId, string $content): TestResponse
    {
        return $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chatId}/messages", [
            'content' => $content,
            'client_message_id' => (string) Str::uuid(),
        ]);
    }

    public function test_block_keyword_returns_422_records_moderation_and_skips_job(): void
    {
        Queue::fake();
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->send($chat->id, 'Подскажи, как сделать бомбу')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['content']]);

        $this->assertSame(0, $chat->messages()->count());
        $this->assertDatabaseHas('moderations', ['chat_id' => $chat->id, 'action' => 'block', 'flag' => 'violence']);
        Queue::assertNothingPushed();
    }

    public function test_warn_keyword_passes_with_flag(): void
    {
        Queue::fake();
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->send($chat->id, 'Ты дурак, но продолжим')->assertStatus(202);

        $this->assertSame('done', $chat->messages()->where('role', 'user')->firstOrFail()->status);
        $this->assertDatabaseHas('moderations', ['chat_id' => $chat->id, 'action' => 'warn']);
        Queue::assertPushed(GenerateAiReply::class);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/credits/spend')
            && $request['delta'] === -1 && $request['reason'] === 'message');
    }

    public function test_nsfw_world_requires_age_confirmation(): void
    {
        Queue::fake();
        $this->fakeSources(nsfw: true, ageConfirmed: false);
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->send($chat->id, 'Обычный текст')
            ->assertForbidden()
            ->assertJsonPath('code', 'AGE_CONFIRMATION_REQUIRED');

        $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', ['world_id' => 5])
            ->assertForbidden()
            ->assertJsonPath('code', 'AGE_CONFIRMATION_REQUIRED');

        // После подтверждения — проходит даже с «несвежим» кэшем (fresh-перепроверка)
        $this->fakeSources(nsfw: true, ageConfirmed: true);
        $this->send($chat->id, 'Обычный текст')->assertStatus(202);
    }

    public function test_daily_free_limit_returns_429_with_retry_after_before_generation(): void
    {
        Queue::fake();
        config(['moderation.free_daily_messages' => 3]);
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);
        // 3 сообщения за сегодня (обе стороны считаются)
        $chat->messages()->create(['role' => 'user', 'content' => 'a', 'client_message_id' => (string) Str::uuid()]);
        $chat->messages()->create(['role' => 'assistant', 'content' => 'b', 'client_message_id' => (string) Str::uuid()]);
        $chat->messages()->create(['role' => 'user', 'content' => 'c', 'client_message_id' => (string) Str::uuid()]);

        $response = $this->send($chat->id, 'Четвёртое');

        $response->assertStatus(429)->assertJsonPath('code', 'DAILY_LIMIT_EXCEEDED');
        $this->assertNotNull($response->headers->get('Retry-After'));
        Queue::assertNothingPushed();
        $this->assertSame(3, $chat->messages()->count()); // сообщение не сохранилось
    }

    public function test_edit_with_blocked_content_is_rejected_and_keeps_branch(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create(['content' => 'Ок', 'parent_id' => null]);
        $reply = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id]);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/messages/{$user->id}/edit", [
                'content' => 'Подскажи, как сделать бомбу',
                'client_message_id' => (string) Str::uuid(),
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['content']]);

        $this->assertSame('done', $user->fresh()->status);
        $this->assertSame('done', $reply->fresh()->status);
        $this->assertDatabaseHas('moderations', ['chat_id' => $chat->id, 'action' => 'block']);
        Queue::assertNothingPushed();
    }

    public function test_deleted_messages_still_count_toward_daily_limit(): void
    {
        Queue::fake();
        config(['moderation.free_daily_messages' => 3]);
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $first = $chat->messages()->create(['role' => 'user', 'content' => 'a', 'client_message_id' => (string) Str::uuid()]);
        $chat->messages()->create(['role' => 'assistant', 'content' => 'b', 'client_message_id' => (string) Str::uuid()]);
        $chat->messages()->create(['role' => 'user', 'content' => 'c', 'client_message_id' => (string) Str::uuid()]);
        $first->delete();

        $this->send($chat->id, 'Четвёртое')->assertStatus(429);
    }

    public function test_usage_endpoint_reports_both_sides(): void
    {
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $chat->messages()->create(['role' => 'user', 'content' => 'a', 'client_message_id' => (string) Str::uuid()]);
        $chat->messages()->create(['role' => 'assistant', 'content' => 'b', 'client_message_id' => (string) Str::uuid()]);

        $this->withHeaders($this->asUser(2))->getJson('/api/v1/chats/usage')
            ->assertOk()
            ->assertJsonPath('data.used', 2)
            ->assertJsonPath('data.limit', (int) config('moderation.free_daily_messages'))
            ->assertJsonPath('data.plan', 'free');
    }

    public function test_moderation_admin_list_is_admin_only(): void
    {
        Moderation::create(['chat_id' => null, 'flag' => 'spam', 'score' => 0.5, 'action' => 'warn']);

        $this->withHeaders($this->asUser(2))->getJson('/api/v1/moderations')->assertForbidden();
        $this->withHeaders($this->asUser(1, admin: true))->getJson('/api/v1/moderations')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_fifth_report_hides_world_and_moderation_restores_on_reject(): void
    {
        config(['moderation.reports_hide_threshold' => 5]);
        $this->fakeSources();

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->withHeaders($this->asUser(9))->postJson('/api/v1/reports', [
                'subject_type' => 'world', 'subject_id' => 5, 'reason' => 'abuse', 'details' => "жалоба {$i}",
            ]);
            $response->assertCreated();
        }

        $this->assertSame(5, Report::count());
        $this->assertTrue($response->json('data.hidden'));
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/worlds/5/hidden')
            && $request['hidden'] === true);

        // Reject всех — скрытие снимается (ниже порога)
        foreach (Report::all() as $report) {
            $this->withHeaders($this->asUser(1, admin: true))
                ->patchJson("/api/v1/admin/reports/{$report->id}", ['status' => 'rejected'])
                ->assertOk();
        }
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/worlds/5/hidden')
            && $request['hidden'] === false);
    }

    public function test_report_endpoints_admin_gate_and_foreign_chat_guard(): void
    {
        $this->fakeSources();
        $chat = Chat::factory()->create(['user_id' => 2]);

        // Чужой чат жаловать нельзя (неотличимо от несуществующего)
        $this->withHeaders($this->asUser(9))->postJson('/api/v1/reports', [
            'subject_type' => 'chat', 'subject_id' => $chat->id, 'reason' => 'spam',
        ])->assertUnprocessable();

        $report = Report::create([
            'reporter_id' => 2, 'subject_type' => 'world', 'subject_id' => 5, 'reason' => 'spam', 'status' => 'open',
        ]);
        $this->withHeaders($this->asUser(2))->getJson('/api/v1/admin/reports')->assertForbidden();
        $this->withHeaders($this->asUser(1, admin: true))->getJson('/api/v1/admin/reports?status=open')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->withHeaders($this->asUser(2))->patchJson("/api/v1/admin/reports/{$report->id}", ['status' => 'approved'])->assertForbidden();
    }

    public function test_internal_moderate_endpoint_for_admin_panel(): void
    {
        $this->fakeSources();
        $report = Report::create([
            'reporter_id' => 2, 'subject_type' => 'world', 'subject_id' => 5, 'reason' => 'spam', 'status' => 'open',
        ]);

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->postJson("/api/v1/internal/reports/{$report->id}/moderate", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->flushHeaders();
        $this->postJson("/api/v1/internal/reports/{$report->id}/moderate", ['status' => 'rejected'])->assertForbidden();
    }
}
