<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\LlmProviderRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

final class ProviderAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): AdminUser
    {
        $this->seed();

        return AdminUser::where('email', 'admin@demo.local')->firstOrFail();
    }

    /** @param array<string, mixed> $attributes */
    private function provider(array $attributes = []): LlmProviderRecord
    {
        $merged = array_merge([
            'slug' => 'fake-dev-'.uniqid(),
            'name' => 'Fake dev',
            'driver' => 'fake',
            'models' => ['fake-model'],
            'default_model' => 'fake-model',
            'is_enabled' => true,
            'is_default' => true,
            'timeout' => 60,
            'updated_at' => now(),
        ], $attributes);

        // Ровно один default в БД (partial unique, TICKET-088).
        if ($merged['is_default']) {
            LlmProviderRecord::query()->where('is_default', true)->update(['is_default' => false]);
        }

        return LlmProviderRecord::query()->create($merged);
    }

    /** @param array<string, mixed> $data */
    private function fakeApi(array $data, int $status = 200): void
    {
        // Http::fake дописывает стабы — сбрасываем фабрику, чтобы новый ответ победил
        Http::swap(new Factory);
        Http::fake([config('services.ai_url').'/*' => Http::response(['data' => $data], $status)]);
    }

    public function test_index_and_detail_render_for_super_admin(): void
    {
        $provider = $this->provider();

        $this->actingAs($this->admin(), 'moonshine')
            ->get('/admin/resource/ai-providers/index')
            ->assertOk()
            ->assertSee('AI-провайдеры')
            ->assertSee('Fake (dev)')
            ->assertSee('Да');

        $this->actingAs($this->admin(), 'moonshine')
            ->get("/admin/resource/ai-providers/detail/{$provider->getKey()}")
            ->assertOk()
            ->assertSee('Редактировать')
            ->assertSee('Переключить доступность')
            ->assertSee('Пинг');
    }

    public function test_moderator_cannot_open_providers_section(): void
    {
        $this->seed();
        $role = MoonshineUserRole::query()->where('name', 'Moderator')->firstOrFail();
        $moderator = AdminUser::create([
            'name' => 'Модератор',
            'email' => 'moderator+'.uniqid().'@demo.local',
            'password' => 'password123',
            'moonshine_user_role_id' => $role->id,
        ]);

        $this->actingAs($moderator, 'moonshine')
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('AI-провайдеры');

        $this->actingAs($moderator, 'moonshine')
            ->get('/admin/resource/ai-providers/index')
            ->assertForbidden();

        $this->actingAs($moderator, 'moonshine')
            ->post('/admin-manage/ai-providers', ['slug' => 'x', 'name' => 'X', 'driver' => 'fake'])
            ->assertForbidden();
    }

    public function test_create_provider_calls_internal_api_and_logs(): void
    {
        $this->fakeApi(['id' => 9, 'slug' => 'openrouter', 'name' => 'OpenRouter', 'driver' => 'openai_compatible'], 201);

        $this->actingAs($this->admin(), 'moonshine')
            ->post('/admin-manage/ai-providers', [
                'slug' => 'openrouter',
                'name' => 'OpenRouter',
                'driver' => 'openai_compatible',
                'base_url' => 'https://openrouter.ai/api/v1',
                'api_key' => 'sk-secret',
                'models' => 'openai/gpt-4o-mini, anthropic/claude-3.5-sonnet',
                'default_model' => 'openai/gpt-4o-mini',
                'timeout' => 60,
                'is_enabled' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['type'] === 'success'
                && str_contains($toast['message'], 'OpenRouter'));

        Http::assertSent(fn ($request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/v1/internal/admin/providers')
            && $request->header('X-Internal-Token') === ['test-internal-secret']
            && $request['models'] === ['openai/gpt-4o-mini', 'anthropic/claude-3.5-sonnet']);

        $this->assertDatabaseHas('admin_activity', ['action' => 'ai_provider_created']);
    }

    public function test_update_toggle_default_and_delete_actions_call_api(): void
    {
        $admin = $this->admin();

        $this->fakeApi(['id' => 5, 'slug' => 'openrouter', 'name' => 'OpenRouter New', 'driver' => 'openai_compatible']);
        $this->actingAs($admin, 'moonshine')
            ->post('/admin-manage/ai-providers/5', ['name' => 'OpenRouter New'])
            ->assertRedirect();
        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && str_ends_with($request->url(), '/api/v1/internal/admin/providers/5'));

        $this->fakeApi(['id' => 5, 'slug' => 'openrouter', 'name' => 'OpenRouter', 'is_enabled' => false]);
        $this->actingAs($admin, 'moonshine')
            ->post('/admin-manage/ai-providers/5/toggle')
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => str_contains($toast['message'], 'выключен'));

        $this->fakeApi(['id' => 5, 'slug' => 'openrouter', 'name' => 'OpenRouter']);
        $this->actingAs($admin, 'moonshine')
            ->post('/admin-manage/ai-providers/5/default')
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => str_contains($toast['message'], 'дефолтным'));

        $this->fakeApi(['deleted' => true, 'id' => 5]);
        $this->actingAs($admin, 'moonshine')
            ->delete('/admin-manage/ai-providers/5')
            ->assertRedirect();

        $this->assertDatabaseHas('admin_activity', ['action' => 'ai_provider_deleted']);
    }

    public function test_ping_shows_latency_on_success_and_error_reason_on_failure(): void
    {
        $admin = $this->admin();

        $this->fakeApi(['ok' => true, 'latency_ms' => 42, 'model' => 'fake-model', 'error' => null]);
        $this->actingAs($admin, 'moonshine')
            ->post('/admin-manage/ai-providers/5/ping')
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['type'] === 'success'
                && str_contains($toast['message'], '42 мс'));

        $this->fakeApi(['ok' => false, 'latency_ms' => 15, 'model' => 'fake-model', 'error' => 'auth failed']);
        $this->actingAs($admin, 'moonshine')
            ->post('/admin-manage/ai-providers/5/ping')
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['type'] === 'error'
                && str_contains($toast['message'], 'auth failed'));
    }

    public function test_internal_api_error_shows_error_toast_instead_of_crash(): void
    {
        Http::fake([config('services.ai_url').'/*' => Http::response(['message' => 'AI-сервис недоступен'], 500)]);

        $this->actingAs($this->admin(), 'moonshine')
            ->post('/admin-manage/ai-providers/5/toggle')
            ->assertRedirect()
            ->assertSessionHas('toast', fn (array $toast): bool => $toast['type'] === 'error');
    }

    public function test_token_is_never_rendered_and_marked_as_present(): void
    {
        $this->provider(['api_key_encrypted' => 'ciphertext-secret-value']);

        $response = $this->actingAs($this->admin(), 'moonshine')
            ->get('/admin/resource/ai-providers/index')
            ->assertOk()
            ->assertSee('Задан');

        $this->assertStringNotContainsString('ciphertext-secret-value', (string) $response->getContent());
    }
}
