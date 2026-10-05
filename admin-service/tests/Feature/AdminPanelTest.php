<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\AiRequestRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use App\Services\ReportModerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use MoonShine\Laravel\Models\MoonshineUserRole;
use RuntimeException;
use Tests\TestCase;

final class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')->assertOk()->assertJsonPath('service', 'admin-service');
    }

    public function test_admin_login_page_is_available_for_guests(): void
    {
        $response = $this->get('/admin');

        // Гость уходит на страницу логина MoonShine (или видит её сразу)
        $this->assertContains($response->getStatusCode(), [200, 302]);
    }

    public function test_custom_moderation_action_requires_moonshine_auth(): void
    {
        $this->post('/admin-moderation/reports/1/moderate', ['status' => 'approved'])
            ->assertRedirect();
    }

    public function test_report_moderator_calls_chat_service_internal_endpoint(): void
    {
        Http::fake(['http://chat-service:8000/*' => Http::response(['data' => ['status' => 'approved']], 200)]);

        app(ReportModerator::class)->moderate(7, 'approved');

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/api/v1/internal/reports/7/moderate')
            && $request['status'] === 'approved'
            && $request->header('X-Internal-Token') === ['test-internal-secret']);
    }

    public function test_report_moderator_failure_throws(): void
    {
        Http::fake(['http://chat-service:8000/*' => Http::response('down', 500)]);

        $this->expectException(RuntimeException::class);
        app(ReportModerator::class)->moderate(7, 'rejected');
    }

    public function test_report_moderator_rejects_invalid_status(): void
    {
        $this->expectException(RuntimeException::class);
        app(ReportModerator::class)->moderate(7, 'deleted');
    }

    public function test_seeded_admin_password_is_hashed_and_login_succeeds(): void
    {
        $this->seed();

        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->assertTrue(Hash::isHashed($admin->password), 'Пароль админа должен быть bcrypt-хэшем');
        $this->assertTrue(Hash::check('password123', $admin->password));

        $this->post('/admin/authenticate', [
            'username' => 'admin@demo.local',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($admin, 'moonshine');
    }

    public function test_seeder_heals_legacy_plaintext_password(): void
    {
        $role = MoonshineUserRole::firstOrCreate(['name' => 'Admin']);
        $admin = AdminUser::create([
            'name' => 'Broken',
            'email' => 'admin@demo.local',
            'password' => 'password123',
            'moonshine_user_role_id' => $role->id,
        ]);
        // Имитируем данные, засеянные до фикса (plaintext в БД в обход cast)
        $admin->getConnection()->table($admin->getTable())
            ->where('id', $admin->id)
            ->update(['password' => 'password123']);

        $this->seed();

        $fresh = $admin->fresh();
        $this->assertTrue(Hash::isHashed($fresh->password));
        $this->assertTrue(Hash::check('password123', $fresh->password));
    }

    public function test_authenticated_admin_sees_dashboard_with_stats(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->actingAs($admin, 'moonshine')
            ->get('/admin')
            ->assertOk()
            ->assertSee('Открытые жалобы')
            ->assertSee('Быстрые действия');
    }

    public function test_admin_resources_index_pages_render(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        foreach (['reports', 'moderations', 'chats', 'worlds', 'ai-requests', 'credits', 'users'] as $resource) {
            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/{$resource}/index")
                ->assertOk();
        }
    }

    public function test_report_subject_label_and_url_resolve_cross_db(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1,
            'title' => 'Тестовый мир '.uniqid(),
            'genre' => 'fantasy',
            'description' => 'Мир для проверки связей.',
            'system_prompt' => 'Ты — мастер.',
        ]);

        $report = ReportRecord::query()->create([
            'reporter_id' => 1,
            'subject_type' => 'world',
            'subject_id' => $world->getKey(),
            'reason' => 'spam',
        ]);

        try {
            $this->assertSame($world->title, $report->subject_label);
            $this->assertNotNull($report->subject_url);
            $this->assertStringContainsString('/admin/resource/worlds/detail/', (string) $report->subject_url);

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/reports/index')
                ->assertOk()
                ->assertSee($world->title);
        } finally {
            $report->delete();
            $world->delete();
        }
    }

    public function test_admin_profile_page_renders_and_ru_locale_is_loaded(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->actingAs($admin, 'moonshine')
            ->get('/admin/page/admin-profile-page')
            ->assertOk()
            ->assertSee('Профиль администратора');

        $this->assertSame('Сохранить', __('moonshine::ui.save'));
        $this->assertSame('Фильтры', __('moonshine::ui.filters'));
    }

    public function test_admin_profile_update_saves_name_and_password(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->actingAs($admin, 'moonshine')->post('/admin/profile', [
            'name' => 'Новый Админ',
            'email' => 'admin@demo.local',
            'avatar' => '',
            'password' => 'newpassword123',
            'password_repeat' => 'newpassword123',
        ])->assertRedirect();

        $fresh = $admin->fresh();
        $this->assertSame('Новый Админ', $fresh->name);
        $this->assertTrue(Hash::check('newpassword123', $fresh->password));
    }

    public function test_report_approve_and_reject_actions_call_moderator(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        Http::fake(['http://chat-service:8000/*' => Http::response(['data' => ['status' => 'ok']], 200)]);

        $this->actingAs($admin, 'moonshine')
            ->post('/admin-moderation/reports/7/approve')
            ->assertRedirect();

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/api/v1/internal/reports/7/moderate')
            && $request['status'] === 'approved');

        $this->actingAs($admin, 'moonshine')
            ->post('/admin-moderation/reports/8/reject')
            ->assertRedirect();

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/api/v1/internal/reports/8/moderate')
            && $request['status'] === 'rejected');
    }

    public function test_cross_db_models_point_to_service_databases(): void
    {
        $this->assertSame('chat_db', (new ModerationRecord)->getConnectionName());
        $this->assertSame('moderations', (new ModerationRecord)->getTable());
        $this->assertSame('reports', (new ReportRecord)->getTable());
        $this->assertSame('ai_db', (new AiRequestRecord)->getConnectionName());
        $this->assertSame('ai_requests', (new AiRequestRecord)->getTable());
        $this->assertSame('credits_ledger', (new CreditsLedgerRecord)->getTable());
        $this->assertSame('auth_db', (new PlatformUser)->getConnectionName());
        $this->assertSame('users', (new PlatformUser)->getTable());
        $this->assertContains('password', (new PlatformUser)->getHidden());
    }
}
