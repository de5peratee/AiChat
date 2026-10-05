<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ChannelAuthorizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ChannelAuthorizerTest extends TestCase
{
    private ChannelAuthorizer $auth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->auth = app(ChannelAuthorizer::class);
    }

    private function fakeAuthService(int $userId = 5, bool $admin = false): void
    {
        Http::fake([
            'http://auth-service:8000/*' => Http::response([
                'data' => ['user' => ['id' => $userId, 'is_admin' => $admin]],
            ], 200),
        ]);
    }

    public function test_empty_token_resolves_no_user(): void
    {
        $this->assertNull($this->auth->userFromToken(null));
        $this->assertNull($this->auth->userFromToken(''));
    }

    public function test_invalid_bearer_resolves_no_user(): void
    {
        Http::fake([
            'http://auth-service:8000/*' => Http::response(['message' => 'Unauthenticated.'], 401),
        ]);

        $this->assertNull($this->auth->userFromToken('bad'));
    }

    public function test_chat_member_is_allowed(): void
    {
        $this->fakeAuthService(5);
        Http::fake([
            'http://auth-service:8000/*' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => Http::response([
                'data' => ['members' => [5, 9], 'world_owner_id' => 9],
            ], 200),
        ]);

        $user = $this->auth->userFromToken('good');
        $this->assertNotNull($user);
        $this->assertTrue($this->auth->canJoinChat($user, 11));
    }

    public function test_chat_stranger_is_denied(): void
    {
        Http::fake([
            'http://auth-service:8000/*' => Http::response([
                'data' => ['user' => ['id' => 42, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => Http::response([
                'data' => ['members' => [5, 9], 'world_owner_id' => 9],
            ], 200),
        ]);

        $user = $this->auth->userFromToken('good');
        $this->assertNotNull($user);
        $this->assertFalse($this->auth->canJoinChat($user, 11));
    }

    public function test_chat_unavailable_downstream_denies_closed(): void
    {
        Http::fake([
            'http://auth-service:8000/*' => Http::response([
                'data' => ['user' => ['id' => 5, 'is_admin' => false]],
            ], 200),
            'http://chat-service:8000/*' => Http::response('error', 500),
        ]);

        $user = $this->auth->userFromToken('good');
        $this->assertNotNull($user);
        $this->assertFalse($this->auth->canJoinChat($user, 11));
    }

    public function test_public_world_visible_to_anyone(): void
    {
        Http::fake([
            'http://world-service:8000/*' => Http::response([
                'data' => ['world' => ['visibility' => 'public', 'owner_id' => 9]],
            ], 200),
        ]);

        $this->assertTrue($this->auth->canViewWorld(['id' => 5, 'is_admin' => false], 3));
    }

    public function test_private_world_visible_to_owner_only(): void
    {
        Http::fake([
            'http://world-service:8000/*' => Http::response([
                'data' => ['world' => ['visibility' => 'private', 'owner_id' => 9]],
            ], 200),
        ]);

        $this->assertTrue($this->auth->canViewWorld(['id' => 9, 'is_admin' => false], 3));
        $this->assertFalse($this->auth->canViewWorld(['id' => 5, 'is_admin' => false], 4));
    }

    public function test_world_owner_sees_private_world(): void
    {
        Http::fake([
            'http://world-service:8000/*' => Http::response([
                'data' => ['world' => ['visibility' => 'private', 'owner_id' => 5]],
            ], 200),
        ]);

        $this->assertTrue($this->auth->canViewWorld(['id' => 5, 'is_admin' => false], 3));
    }

    public function test_transport_failures_deny_closed(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->assertNull($this->auth->userFromToken('token'));
        $this->assertFalse($this->auth->canJoinChat(['id' => 5, 'is_admin' => false], 11));
        $this->assertFalse($this->auth->canViewWorld(['id' => 5, 'is_admin' => false], 3));
    }
}
