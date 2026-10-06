<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Llm\FakeProvider;
use App\Llm\LlmProviderFactory;
use App\Llm\OpenAiProvider;
use App\Llm\ProviderRegistry;
use App\Models\LlmProvider as LlmProviderRecord;
use Database\Seeders\LlmProviderSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ProviderRegistryTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function internal(): array
    {
        return ['X-Internal-Token' => 'test-internal-secret'];
    }

    /** @param array<string, mixed> $attributes */
    private function provider(array $attributes = []): LlmProviderRecord
    {
        app(ProviderRegistry::class)->flush();

        return LlmProviderRecord::query()->create(array_merge([
            'slug' => 'fake-dev',
            'name' => 'Fake dev',
            'driver' => 'fake',
            'models' => ['fake-model'],
            'default_model' => 'fake-model',
            'is_enabled' => true,
            'is_default' => true,
            'timeout' => 60,
        ], $attributes));
    }

    public function test_contract_drivers_are_registered_and_match_check_constraint(): void
    {
        $this->assertSame(['openai', 'openai_compatible', 'ollama', 'fake'], ProviderRegistry::DRIVERS);
        $this->assertSame(ProviderRegistry::DRIVERS, LlmProviderFactory::DRIVERS);
    }

    public function test_llm_provider_seeder_ships_cheap_nsfw_openrouter_presets(): void
    {
        $this->seed(LlmProviderSeeder::class);

        $openrouter = LlmProviderRecord::query()->where('slug', 'openrouter')->firstOrFail();

        $this->assertSame('openai_compatible', $openrouter->driver);
        $this->assertSame('https://openrouter.ai/api/v1', $openrouter->base_url);
        $this->assertSame('thedrummer/cydonia-24b-v4.1', $openrouter->default_model);
        $this->assertContains('thedrummer/cydonia-24b-v4.1', $openrouter->models);
        $this->assertContains('cognitivecomputations/dolphin-mistral-24b-venice-edition', $openrouter->models);
        $this->assertContains('thedrummer/unslopnemo-12b', $openrouter->models);
        $this->assertContains('sao10k/l3.3-euryale-70b', $openrouter->models);
        $this->assertFalse($openrouter->is_enabled);
        $this->assertFalse($openrouter->has_api_key);
    }

    public function test_provider_key_is_encrypted_and_never_exposed(): void
    {
        $provider = $this->provider(['api_key_encrypted' => 'sk-super-secret']);

        $raw = (string) DB::table('llm_providers')->where('id', $provider->id)->value('api_key_encrypted');
        $this->assertNotSame('sk-super-secret', $raw);
        $this->assertSame('sk-super-secret', $provider->fresh()->api_key_encrypted);

        $serialized = $provider->fresh()->toArray();
        $this->assertArrayNotHasKey('api_key_encrypted', $serialized);
        $this->assertTrue($serialized['has_api_key']);
    }

    public function test_registry_catalog_is_cached_and_flushed(): void
    {
        $this->provider(['slug' => 'first']);
        $registry = app(ProviderRegistry::class);

        $this->assertSame(['first'], $registry->enabledSlugs());
        $this->assertSame('first', $registry->defaultSlug());

        DB::table('llm_providers')->update(['is_enabled' => false]);
        $this->assertSame(['first'], $registry->enabledSlugs(), 'каталог должен читаться из кеша');

        $this->flushHeaders();
        $this->withHeaders($this->internal())
            ->postJson('/api/v1/internal/admin/providers/cache/clear')
            ->assertOk();

        $this->assertSame([], app(ProviderRegistry::class)->enabledSlugs());
        $this->assertNull(app(ProviderRegistry::class)->defaultSlug());
    }

    public function test_resolve_falls_back_from_disabled_to_default(): void
    {
        $this->provider(['slug' => 'primary', 'is_default' => true]);
        $this->provider(['slug' => 'secondary', 'is_enabled' => false, 'is_default' => false]);

        $registry = app(ProviderRegistry::class);

        $this->assertSame('primary', $registry->resolve('secondary')?->slug, 'выключенный заменяется дефолтным');
        $this->assertSame('primary', $registry->resolve(null)?->slug);
        $this->assertSame('primary', $registry->resolve('missing')?->slug);
    }

    public function test_factory_prefers_registry_and_keeps_env_fallback_when_empty(): void
    {
        $factory = app(LlmProviderFactory::class);

        config(['ai.provider' => 'fake']);
        $this->assertInstanceOf(FakeProvider::class, $factory->create());

        $this->provider(['slug' => 'registry-fake']);
        app(ProviderRegistry::class)->flush();

        $this->assertInstanceOf(FakeProvider::class, $factory->create());
        $this->assertInstanceOf(FakeProvider::class, $factory->create('registry-fake'));

        $this->expectException(\InvalidArgumentException::class);
        $factory->create('unknown');
    }

    public function test_factory_builds_openai_compatible_from_record(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => 'ok']]]], 200)]);

        $this->provider([
            'slug' => 'openrouter',
            'name' => 'OpenRouter',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'api_key_encrypted' => 'sk-or-key',
            'is_default' => false,
        ]);

        $provider = app(LlmProviderFactory::class)->create('openrouter');
        $this->assertInstanceOf(OpenAiProvider::class, $provider);
        $this->assertSame('openrouter', $provider->name());

        $this->assertSame('ok', $provider->chatOnce([['role' => 'user', 'content' => 'ping']]));

        Http::assertSent(fn ($request): bool => $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer sk-or-key'));
    }

    public function test_admin_api_requires_internal_token(): void
    {
        $this->getJson('/api/v1/internal/admin/providers')->assertForbidden();
        $this->getJson('/api/v1/internal/admin/providers', ['X-Internal-Token' => 'wrong'])->assertForbidden();
    }

    public function test_admin_api_crud_never_returns_secret(): void
    {
        $create = $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', [
            'slug' => 'openrouter',
            'name' => 'OpenRouter',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'api_key' => 'sk-secret-value',
            'models' => ['openai/gpt-4o-mini'],
            'default_model' => 'openai/gpt-4o-mini',
        ])->assertCreated();

        $create->assertJsonPath('data.slug', 'openrouter')
            ->assertJsonPath('data.has_api_key', true)
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.is_enabled', true);
        $this->assertStringNotContainsString('sk-secret-value', (string) $create->getContent());

        $list = $this->withHeaders($this->internal())->getJson('/api/v1/internal/admin/providers')->assertOk();
        $this->assertStringNotContainsString('sk-secret-value', (string) $list->getContent());

        $id = (int) $create->json('data.id');
        $update = $this->withHeaders($this->internal())->patchJson("/api/v1/internal/admin/providers/{$id}", [
            'name' => 'OpenRouter New',
        ])->assertOk();
        $this->assertStringNotContainsString('sk-secret-value', (string) $update->getContent());

        // Пустой api_key в PATCH не стирает сохранённый
        $this->withHeaders($this->internal())->patchJson("/api/v1/internal/admin/providers/{$id}", ['api_key' => ''])->assertOk();
        $this->assertTrue(LlmProviderRecord::query()->findOrFail($id)->has_api_key);
    }

    public function test_default_rules_are_enforced(): void
    {
        $first = $this->provider(['slug' => 'primary']);

        // Нельзя выключить дефолт
        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/admin/providers/{$first->id}/toggle")
            ->assertUnprocessable();

        // Второй провайдер: выключен — нельзя сделать дефолтом
        $second = $this->provider(['slug' => 'secondary', 'is_enabled' => false, 'is_default' => false]);
        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/admin/providers/{$second->id}/set-default")
            ->assertUnprocessable();

        // Включаем и делаем дефолтом — ровно один default
        $this->withHeaders($this->internal())->postJson("/api/v1/internal/admin/providers/{$second->id}/toggle")->assertOk();
        $this->withHeaders($this->internal())->postJson("/api/v1/internal/admin/providers/{$second->id}/set-default")->assertOk();

        $this->assertSame(0, LlmProviderRecord::query()->where('is_default', true)->where('id', '!=', $second->id)->count());
        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);

        // Нельзя удалить дефолт
        $this->withHeaders($this->internal())
            ->deleteJson("/api/v1/internal/admin/providers/{$second->id}")
            ->assertUnprocessable();

        // Обычный провайдер удаляется
        $this->withHeaders($this->internal())
            ->deleteJson("/api/v1/internal/admin/providers/{$first->id}")
            ->assertOk();
    }

    public function test_unknown_driver_and_compatible_without_base_url_are_rejected(): void
    {
        $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', [
            'slug' => 'weird',
            'name' => 'Weird',
            'driver' => 'anthropic',
        ])->assertUnprocessable();

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', [
            'slug' => 'compatible',
            'name' => 'Compatible',
            'driver' => 'openai_compatible',
        ])->assertUnprocessable()->assertJsonValidationErrors('base_url');
    }

    public function test_ping_reports_ok_and_safe_error(): void
    {
        $fake = $this->provider(['slug' => 'ping-fake']);
        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/admin/providers/{$fake->id}/ping")
            ->assertOk()
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.model', 'fake-model');

        Http::fake(['example.test/*' => Http::response('provider down', 500)]);

        $broken = $this->provider([
            'slug' => 'broken',
            'driver' => 'openai_compatible',
            'base_url' => 'https://example.test/v1',
            'api_key_encrypted' => 'sk-hidden-key',
            'is_default' => false,
        ]);

        $response = $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/admin/providers/{$broken->id}/ping")
            ->assertOk()
            ->assertJsonPath('data.ok', false);

        $this->assertStringNotContainsString('sk-hidden-key', (string) $response->getContent());
    }

    public function test_available_endpoints_expose_only_enabled_and_hide_secrets(): void
    {
        $this->provider(['slug' => 'enabled-one']);
        $this->provider([
            'slug' => 'disabled-one',
            'is_enabled' => false,
            'is_default' => false,
            'api_key_encrypted' => 'super-secret-token',
        ]);

        $internal = $this->withHeaders($this->internal())
            ->getJson('/api/v1/internal/providers/available')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'enabled-one');

        $this->assertArrayNotHasKey('has_api_key', (array) $internal->json('data.0'));
        $this->assertStringNotContainsString('super-secret-token', (string) $internal->getContent());

        $this->getJson('/api/v1/ai/providers')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'enabled-one');
    }

    public function test_llm_once_routes_to_selected_provider_and_falls_back_to_default(): void
    {
        $this->provider(['slug' => 'fake-default']);
        $this->provider([
            'slug' => 'openrouter',
            'name' => 'OpenRouter',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'api_key_encrypted' => 'sk-or-key',
            'is_default' => false,
        ]);

        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => 'or']]]], 200)]);

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/once', [
            'messages' => [['role' => 'user', 'content' => 'hi']],
            'provider' => 'openrouter',
        ])->assertOk()
            ->assertJsonPath('data.provider', 'openrouter')
            ->assertJsonPath('data.content', 'or');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'openrouter.ai'));

        // Выключенный/неизвестный slug → дефолт (fake), чат не ломается
        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/once', [
            'messages' => [['role' => 'user', 'content' => 'hi']],
            'provider' => 'removed-provider',
        ])->assertOk()
            ->assertJsonPath('data.provider', 'fake');
    }

    public function test_only_one_default_provider_is_allowed_by_db(): void
    {
        $this->provider(['slug' => 'p-default', 'is_default' => true]);

        $this->expectException(QueryException::class);
        $this->provider(['slug' => 'p-second', 'is_default' => true]);
    }

    public function test_update_with_null_fields_preserves_values(): void
    {
        $create = $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', [
            'slug' => 'nulltest',
            'name' => 'Null Test',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'models' => ['m1', 'm2'],
            'default_model' => 'm1',
            'timeout' => 45,
            'is_enabled' => true,
        ])->assertCreated();

        $id = (int) $create->json('data.id');

        $this->withHeaders($this->internal())->patchJson("/api/v1/internal/admin/providers/{$id}", [
            'models' => null,
            'timeout' => null,
            'is_enabled' => null,
        ])->assertOk()
            ->assertJsonPath('data.timeout', 45)
            ->assertJsonPath('data.is_enabled', true)
            ->assertJsonPath('data.models', ['m1', 'm2']);
    }

    public function test_base_url_rejects_private_and_non_http_hosts(): void
    {
        $payload = [
            'slug' => 'ssrf-test',
            'name' => 'SSRF',
            'driver' => 'openai_compatible',
            'models' => ['m'],
        ];

        foreach (['http://169.254.169.254/latest', 'http://127.0.0.1:11434/v1', 'http://10.0.0.5/v1', 'file:///etc/passwd', 'http://localhost:8000'] as $bad) {
            $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', $payload + ['base_url' => $bad])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('base_url');
        }
    }

    public function test_long_provider_slug_is_loggable_in_ai_requests(): void
    {
        $slug = str_repeat('a', 40);

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/admin/providers', [
            'slug' => $slug,
            'name' => 'Long Slug',
            'driver' => 'fake',
            'models' => ['m'],
            'is_enabled' => true,
        ])->assertCreated();

        // Колонка ai_requests.provider расширена до 60 — длинный slug не роняет запись.
        DB::table('ai_requests')->insert([
            'provider' => $slug,
            'model' => 'm',
            'purpose' => 'reply',
            'status' => 'ok',
            'created_at' => now(),
        ]);

        $this->assertSame($slug, DB::table('ai_requests')->orderByDesc('id')->value('provider'));
    }
}
