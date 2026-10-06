<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InternalAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_me_without_internal_token_returns_403(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['chat:write'], now()->addDays(30))->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/internal/me')->assertForbidden();
    }

    public function test_internal_me_with_wrong_internal_token_returns_403(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['chat:write'], now()->addDays(30))->plainTextToken;

        $this->withToken($token)
            ->withHeader('X-Internal-Token', 'wrong-secret')
            ->getJson('/api/v1/internal/me')
            ->assertForbidden();
    }

    public function test_internal_me_with_valid_tokens_returns_user(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['chat:write'], now()->addDays(30))->plainTextToken;

        $this->withToken($token)
            ->withHeader('X-Internal-Token', 'test-internal-secret')
            ->getJson('/api/v1/internal/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_internal_me_with_invalid_bearer_returns_401(): void
    {
        $this->withHeader('X-Internal-Token', 'test-internal-secret')
            ->withToken('invalid-token')
            ->getJson('/api/v1/internal/me')
            ->assertUnauthorized();
    }

    public function test_internal_users_returns_name_and_default_persona(): void
    {
        $user = User::factory()->create(['name' => 'Алиса']);
        $user->personas()->create(['name' => 'Странница', 'details' => 'Ищет сервер.', 'is_default' => true]);

        $this->withHeader('X-Internal-Token', 'test-internal-secret')
            ->getJson("/api/v1/internal/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Алиса')
            ->assertJsonPath('data.persona.name', 'Странница');

        $this->flushHeaders();
        $this->getJson("/api/v1/internal/users/{$user->id}")->assertForbidden();
    }

    public function test_internal_users_batch_returns_minimal_authors(): void
    {
        $alice = User::factory()->create(['name' => 'Алиса', 'avatar_url' => 'https://cdn/a.png']);
        $bob = User::factory()->create(['name' => 'Боб']);

        $this->withHeader('X-Internal-Token', 'test-internal-secret')
            ->postJson('/api/v1/internal/users/batch', ['ids' => [$alice->id, $bob->id, 999999]])
            ->assertOk()
            ->assertJsonCount(2, 'data.users')
            ->assertJsonPath('data.users.0.name', 'Алиса')
            ->assertJsonPath('data.users.0.avatar_url', 'https://cdn/a.png')
            ->assertJsonPath('data.users.1.avatar_url', null);

        $this->flushHeaders();
        $this->postJson('/api/v1/internal/users/batch', ['ids' => [$alice->id]])->assertForbidden();
    }
}
