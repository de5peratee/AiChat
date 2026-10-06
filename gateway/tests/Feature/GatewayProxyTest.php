<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GatewayProxyTest extends TestCase
{
    private function fakeIntrospect(int $userId = 5, bool $admin = false): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => $userId, 'is_admin' => $admin]],
            ], 200),
        ]);
    }

    public function test_guest_without_token_gets_401(): void
    {
        $this->getJson('/api/v1/worlds')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_invalid_token_gets_401(): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->withToken('bad-token')->getJson('/api/v1/worlds')->assertUnauthorized();
    }

    public function test_invalid_token_is_negatively_cached_between_requests(): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->withToken('bad-token')->getJson('/api/v1/worlds')->assertUnauthorized();
        $this->withToken('bad-token')->getJson('/api/v1/worlds')->assertUnauthorized();

        Http::assertSentCount(1);
    }

    public function test_public_register_proxies_without_introspect(): void
    {
        Http::fake([
            'http://auth-service:8000/*' => Http::response(['data' => ['user' => ['id' => 1]]], 201),
        ]);

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Алиса',
            'email' => 'a@demo.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()->assertJsonPath('data.user.id', 1);
        Http::assertSent(fn ($request): bool => ! $request->hasHeader('X-User-Id')
            && $request->header('X-Internal-Token') === ['test-internal-secret']);
    }

    public function test_proxy_forwards_user_headers_and_request_id(): void
    {
        $this->fakeIntrospect(5);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://world-service:8000/*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withToken('good-token')
            ->withHeader('X-Request-Id', 'req-123')
            ->getJson('/api/v1/worlds');

        $response->assertOk()->assertHeader('X-Request-Id', 'req-123');
        Http::assertSent(function ($request): bool {
            return str_starts_with($request->url(), 'http://world-service:8000/api/v1/worlds')
                && $request->header('X-User-Id') === ['5']
                && $request->header('X-User-Is-Admin') === ['0']
                && $request->header('X-Internal-Token') === ['test-internal-secret']
                && $request->header('X-Request-Id') === ['req-123'];
        });
    }

    public function test_patch_me_proxies_to_auth_service_with_payload(): void
    {
        $this->fakeIntrospect(5);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://auth-service:8000/api/v1/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'name' => 'Новое имя']],
            ], 200),
        ]);

        $response = $this->withToken('good-token')
            ->patchJson('/api/v1/me', ['name' => 'Новое имя']);

        $response->assertOk()->assertJsonPath('data.user.name', 'Новое имя');
        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH'
            && $request->url() === 'http://auth-service:8000/api/v1/me'
            && $request['name'] === 'Новое имя'
            && $request->header('X-User-Id') === ['5']);
    }

    public function test_response_generates_request_id_when_missing(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://world-service:8000/*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withToken('good-token')->getJson('/api/v1/worlds');

        $response->assertOk();
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
    }

    public function test_chat_send_throttle_returns_429_with_retry_after(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 7, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => Http::response(['data' => ['id' => 1]], 202),
        ]);

        $last = null;
        for ($i = 0; $i < 31; $i++) {
            $last = $this->withToken('good-token')->postJson('/api/v1/chats/11/messages', [
                'content' => 'Привет',
            ]);
        }

        $last->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_internal_paths_are_never_proxied(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
        ]);

        $this->withToken('good-token')->getJson('/api/v1/internal/me')->assertNotFound();
    }

    public function test_unknown_resource_returns_404_json(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
        ]);

        $this->withToken('good-token')->getJson('/api/v1/nope')->assertNotFound();
    }

    public function test_sse_stream_proxies_chunks_without_buffering(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => Http::response(
                "data: {\"delta\":\"Туман \"}\n\ndata: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);

        $response = $this->withToken('good-token')
            ->get('/api/v1/chats/11/stream?client_message_id=550e8400-e29b-41d4-a716-446655440000');

        $response->assertOk();
        $this->assertStringStartsWith('text/event-stream', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('data: {"delta":"Туман "}', $response->streamedContent());
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'chat-service:8000/api/v1/chats/11/stream')
            && $request->header('X-User-Id') === ['5']);
    }

    public function test_public_share_route_proxies_without_introspect(): void
    {
        Http::fake([
            'http://world-service:8000/*' => Http::response(['data' => ['title' => 'Мир']], 200),
        ]);

        $response = $this->getJson('/api/v1/s/abcdefghijklmnopqrstuvwxyz123456');

        $response->assertOk()->assertJsonPath('data.title', 'Мир');
        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'http://world-service:8000/api/v1/s/'));
    }

    public function test_broadcast_auth_guest_gets_401(): void
    {
        $this->postJson('/api/v1/broadcasting/auth', [
            'socket_id' => '1.1',
            'channel_name' => 'private-chat.11',
        ])->assertUnauthorized();
    }

    public function test_admin_routes_split_between_ai_and_chat(): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => true]],
            ], 200),
            'http://ai-orchestrator:8000/*' => Http::response(['data' => ['from' => 'ai']], 200),
            'http://chat-service:8000/*' => Http::response(['data' => ['from' => 'chat']], 200),
        ]);

        $this->withToken('good-token')->getJson('/api/v1/admin/usage')->assertOk()->assertJsonPath('data.from', 'ai');
        $this->withToken('good-token')->getJson('/api/v1/admin/reports')->assertOk()->assertJsonPath('data.from', 'chat');
        $this->withToken('good-token')->getJson('/api/v1/reports')->assertOk()->assertJsonPath('data.from', 'chat');

        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'http://ai-orchestrator:8000/api/v1/admin/usage'));
        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'http://chat-service:8000/api/v1/admin/reports'));
    }

    public function test_health_deep_reports_service_statuses(): void
    {
        Http::fake([
            'http://auth-service:8000/health' => Http::response(['status' => 'ok'], 200),
            'http://world-service:8000/health' => Http::response('down', 500),
            'http://chat-service:8000/health' => Http::response('down', 500),
            'http://ai-orchestrator:8000/health' => Http::response('down', 500),
        ]);

        $response = $this->getJson('/health/deep');

        $response->assertOk()
            ->assertJsonPath('services.auth-service', 'ok')
            ->assertJsonPath('services.world-service', 'unreachable')
            ->assertJsonPath('services.chat-service', 'unreachable');
    }

    public function test_introspect_transport_failure_returns_401(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->withToken('any')->getJson('/api/v1/worlds')->assertUnauthorized();
    }

    public function test_upstream_unavailable_returns_502(): void
    {
        $this->fakeIntrospect();
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://world-service:8000/*' => fn () => throw new ConnectionException('down'),
        ]);

        $this->withToken('good-token')->getJson('/api/v1/worlds')->assertStatus(502);
    }

    public function test_broadcast_auth_downstream_transport_failure_is_403(): void
    {
        $this->fakeIntrospect(5);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => fn () => throw new ConnectionException('down'),
        ]);

        $this->withToken('good-token')->postJson('/api/v1/broadcasting/auth', [
            'socket_id' => '1.1', 'channel_name' => 'private-chat.11',
        ])->assertForbidden();
    }

    public function test_ai_providers_route_proxies_to_ai_service(): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://ai-orchestrator:8000/*' => Http::response(['data' => [['slug' => 'fake', 'is_default' => true]]], 200),
        ]);

        $this->withToken('good-token')->getJson('/api/v1/ai/providers')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'fake');

        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'http://ai-orchestrator:8000/api/v1/ai/providers'));
    }
}
