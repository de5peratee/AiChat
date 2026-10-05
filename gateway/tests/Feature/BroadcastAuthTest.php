<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BroadcastAuthTest extends TestCase
{
    private function fakeIntrospect(int $userId = 5): void
    {
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response([
                'data' => ['user' => ['id' => $userId, 'is_admin' => false]],
            ], 200),
        ]);
    }

    /** @return array<string, string> */
    private function authPayload(string $channel = 'private-chat.11'): array
    {
        return ['socket_id' => '1234.5678', 'channel_name' => $channel];
    }

    public function test_guest_gets_401(): void
    {
        $this->postJson('/api/v1/broadcasting/auth', $this->authPayload())->assertUnauthorized();
    }

    public function test_invalid_channel_name_is_422(): void
    {
        $this->fakeIntrospect();

        $this->withToken('good-token')
            ->postJson('/api/v1/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => 'private-hack.1'])
            ->assertUnprocessable();
        $this->withToken('good-token')
            ->postJson('/api/v1/broadcasting/auth', ['socket_id' => 'bad', 'channel_name' => 'private-chat.1'])
            ->assertUnprocessable();
    }

    public function test_chat_member_receives_pusher_signature(): void
    {
        $this->fakeIntrospect(5);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['data' => ['user' => ['id' => 5, 'is_admin' => false]]], 200),
            'http://chat-service:8000/api/v1/internal/chats/11/members' => Http::response([
                'data' => ['members' => [5, 9], 'world_owner_id' => 9],
            ], 200),
        ]);

        $response = $this->withToken('good-token')->postJson('/api/v1/broadcasting/auth', $this->authPayload());

        $response->assertOk();
        $auth = (string) $response->json('auth');
        $this->assertStringStartsWith('local-key:', $auth);
        $expected = hash_hmac('sha256', '1234.5678:private-chat.11', 'local-secret');
        $this->assertSame('local-key:'.$expected, $auth);
    }

    public function test_chat_stranger_is_403(): void
    {
        $this->fakeIntrospect(42);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['data' => ['user' => ['id' => 42, 'is_admin' => false]]], 200),
            'http://chat-service:8000/api/v1/internal/chats/11/members' => Http::response([
                'data' => ['members' => [5, 9], 'world_owner_id' => 9],
            ], 200),
        ]);

        $this->withToken('good-token')->postJson('/api/v1/broadcasting/auth', $this->authPayload())->assertForbidden();
    }

    public function test_public_world_channel_allowed_private_denied(): void
    {
        $this->fakeIntrospect(42);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['data' => ['user' => ['id' => 42, 'is_admin' => false]]], 200),
            'http://world-service:8000/api/v1/internal/worlds/3' => Http::response([
                'data' => ['world' => ['visibility' => 'public', 'owner_id' => 9]],
            ], 200),
        ]);

        $this->withToken('good-token')
            ->postJson('/api/v1/broadcasting/auth', $this->authPayload('private-world.3'))
            ->assertOk();

        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['data' => ['user' => ['id' => 42, 'is_admin' => false]]], 200),
            'http://world-service:8000/api/v1/internal/worlds/4' => Http::response([
                'data' => ['world' => ['visibility' => 'private', 'owner_id' => 9]],
            ], 200),
        ]);

        $this->withToken('good-token')
            ->postJson('/api/v1/broadcasting/auth', $this->authPayload('private-world.4'))
            ->assertForbidden();
    }

    public function test_downstream_unavailable_denies_closed(): void
    {
        $this->fakeIntrospect(5);
        Http::fake([
            'http://auth-service:8000/api/v1/internal/me' => Http::response(['data' => ['user' => ['id' => 5, 'is_admin' => false]]], 200),
            'http://chat-service:8000/*' => Http::response('down', 500),
        ]);

        $this->withToken('good-token')->postJson('/api/v1/broadcasting/auth', $this->authPayload())->assertForbidden();
    }
}
