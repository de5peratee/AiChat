<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Алиса',
            'email' => 'a@demo.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'a@demo.local')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name'], 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'a@demo.local']);
        $this->assertDatabaseHas('activity_log', ['action' => 'register']);
    }

    public function test_register_with_duplicate_email_returns_422(): void
    {
        User::factory()->create(['email' => 'dup@demo.local']);

        $this->postJson('/api/v1/register', [
            'name' => 'Боб',
            'email' => 'dup@demo.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_register_validates_password_min_length(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Боб',
            'email' => 'b@demo.local',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable();
    }

    public function test_login_returns_token_and_logs_activity(): void
    {
        User::factory()->create(['email' => 'a@demo.local']);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'a@demo.local',
            'password' => 'password123',
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['user' => ['id'], 'token']]);
        $this->assertDatabaseHas('activity_log', ['action' => 'login']);
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        User::factory()->create(['email' => 'a@demo.local']);

        $this->postJson('/api/v1/login', [
            'email' => 'a@demo.local',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_me_returns_user_for_authenticated_request(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_me_without_token_returns_401(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_public_profile_exposes_only_safe_fields(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create(['name' => 'Алиса', 'avatar_url' => 'https://cdn/a.png']);

        $this->actingAs($viewer)->getJson("/api/v1/users/{$author->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Алиса')
            ->assertJsonPath('data.avatar_url', 'https://cdn/a.png')
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.plan')
            ->assertJsonMissingPath('data.is_admin');
    }

    public function test_public_profile_requires_auth(): void
    {
        $author = User::factory()->create();

        $this->getJson("/api/v1/users/{$author->id}")->assertUnauthorized();
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['chat:write'], now()->addDays(30))->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        // RequestGuard кэширует юзера внутри одного процесса: в реальных HTTP-запросах
        // каждый запрос — новый процесс, в тестах сбрасываем гарды вручную.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_issued_token_has_abilities_and_30d_expiry(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['chat:write', 'world:manage'], now()->addDays(30))->accessToken;

        $this->assertEqualsCanonicalizing(['chat:write', 'world:manage'], $token->abilities);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $token->expires_at->timestamp, 60);
    }

    public function test_email_lookup_is_case_insensitive(): void
    {
        User::factory()->create(['email' => 'Case@demo.local']);

        $this->postJson('/api/v1/login', [
            'email' => 'case@demo.local',
            'password' => 'password123',
        ])->assertOk();
    }

    public function test_update_me_changes_name_and_age_confirmation(): void
    {
        $user = User::factory()->create(['name' => 'Старое имя', 'age_confirmed' => false]);

        $this->actingAs($user)->patchJson('/api/v1/me', [
            'name' => 'Новое имя',
            'age_confirmed' => true,
        ])->assertOk()
            ->assertJsonPath('data.user.name', 'Новое имя')
            ->assertJsonPath('data.user.age_confirmed', true);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Новое имя', 'age_confirmed' => true]);

        $this->actingAs($user)->patchJson('/api/v1/me', ['name' => 'x'])->assertUnprocessable();
    }

    public function test_entitlements_matrix_is_exposed_for_plan(): void
    {
        $user = User::factory()->create(['plan' => 'free']);

        $this->actingAs($user)->getJson('/api/v1/me/entitlements')
            ->assertOk()
            ->assertJsonPath('data.plan', 'free')
            ->assertJsonPath('data.daily_messages', (int) config('plans.free.daily_messages'))
            ->assertJsonPath('data.providers', 'default')
            ->assertJsonPath('data.custom_prompts', false);

        $this->actingAs($user)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.entitlements.plan', 'free')
            ->assertJsonPath('data.user.entitlements.worlds', (int) config('plans.free.worlds'));

        $user->update(['plan' => 'pro']);

        $this->actingAs($user->fresh())->getJson('/api/v1/me/entitlements')
            ->assertOk()
            ->assertJsonPath('data.plan', 'pro')
            ->assertJsonPath('data.daily_messages', null)
            ->assertJsonPath('data.providers', 'all')
            ->assertJsonPath('data.custom_prompts', true);
    }
}
