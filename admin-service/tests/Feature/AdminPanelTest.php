<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\AdminUser;
use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\CreditBalanceRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\UserPersonaRecord;
use App\Models\WorldLocationRecord;
use App\Models\WorldLoreRecord;
use App\Models\WorldPersonaRecord;
use App\Models\WorldRecord;
use App\Services\ReportModerator;
use App\Services\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use MoonShine\Laravel\Models\MoonshineUserRole;
use RuntimeException;
use Tests\TestCase;

final class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_branding_is_sopire(): void
    {
        $this->assertSame('Sopire Admin', config('moonshine.title'));

        foreach (['logo-light.svg', 'logo-dark.svg', 'icon-light.svg', 'icon-dark.svg', 'favicon.svg'] as $asset) {
            $this->assertFileExists(public_path('img/'.$asset));
        }

        $this->get('/admin/login')->assertSee('Sopire');
    }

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
            ->assertSee('Последние действия')
            ->assertSee('Состояние системы')
            ->assertSee('Сообщения в чатах');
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

    public function test_management_actions_toggle_entities(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $user = PlatformUser::query()->forceCreate([
            'name' => 'Тестовый Юзер',
            'email' => 'manage+'.uniqid().'@demo.local',
            'password' => 'x',
            'plan' => 'free',
            'age_confirmed' => false,
            'is_admin' => false,
        ]);
        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Управляемый мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир для теста управления.', 'system_prompt' => 'Ты — мастер.',
            'visibility' => 'private', 'nsfw' => false, 'is_featured' => false,
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Управляемый чат', 'is_pinned' => false, 'is_archived' => false,
        ]);
        $report = ReportRecord::query()->create([
            'reporter_id' => 1, 'subject_type' => 'world', 'subject_id' => $world->getKey(),
            'reason' => 'spam', 'status' => 'approved',
        ]);

        try {
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/users/{$user->getKey()}/plan")->assertRedirect();
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/users/{$user->getKey()}/age")->assertRedirect();
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/users/{$user->getKey()}/admin")->assertRedirect();
            $fresh = $user->fresh();
            $this->assertSame('pro', $fresh->plan);
            $this->assertTrue($fresh->age_confirmed);
            $this->assertTrue($fresh->is_admin);

            $this->actingAs($admin, 'moonshine')->post("/admin-manage/worlds/{$world->getKey()}/visibility")->assertRedirect();
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/worlds/{$world->getKey()}/nsfw")->assertRedirect();
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/worlds/{$world->getKey()}/featured")->assertRedirect();
            $fresh = $world->fresh();
            $this->assertSame('public', $fresh->visibility);
            $this->assertTrue($fresh->nsfw);
            $this->assertTrue($fresh->is_featured);

            $this->actingAs($admin, 'moonshine')->post("/admin-manage/chats/{$chat->getKey()}/pin")->assertRedirect();
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/chats/{$chat->getKey()}/archive")->assertRedirect();
            $fresh = $chat->fresh();
            $this->assertTrue($fresh->is_pinned);
            $this->assertTrue($fresh->is_archived);

            $this->actingAs($admin, 'moonshine')->delete("/admin-manage/chats/{$chat->getKey()}")->assertRedirect();
            $this->assertSoftDeleted($chat);

            $this->actingAs($admin, 'moonshine')->post("/admin-moderation/reports/{$report->getKey()}/reopen")->assertRedirect();
            $this->assertSame('open', $report->fresh()->status);
        } finally {
            $report->delete();
            $chat->forceDelete();
            $world->forceDelete();
            $user->delete();
        }
    }

    public function test_password_reset_stores_hash_not_plaintext(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $user = PlatformUser::query()->forceCreate([
            'name' => 'Пароль Юзер', 'email' => 'pass+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'free', 'age_confirmed' => false, 'is_admin' => false,
        ]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->post("/admin-manage/users/{$user->getKey()}/password")
                ->assertRedirect()
                ->assertSessionHas('toast');

            $message = (string) (session('toast')['message'] ?? '');
            preg_match('/#\d+: (\S+) —/u', $message, $matches);
            $plain = $matches[1] ?? '';

            $hash = (string) PlatformUser::query()->whereKey($user->getKey())->value('password');

            $this->assertNotEmpty($plain, 'Временный пароль должен быть показан в тосте.');
            $this->assertNotSame($plain, $hash, 'Пароль не должен храниться в открытом виде.');
            $this->assertTrue(Hash::check($plain, $hash), 'Сохранённый хэш должен соответствовать показанному паролю.');
        } finally {
            $user->delete();
        }
    }

    public function test_credits_topup_adds_balance_and_ledger(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();
        $userId = random_int(100000, 999999);

        try {
            $this->actingAs($admin, 'moonshine')
                ->post('/admin-manage/credits/topup', ['user_id' => $userId, 'amount' => 250, 'reason' => 'тест'])
                ->assertRedirect();

            $this->assertSame(250, (int) CreditBalanceRecord::query()->where('user_id', $userId)->value('balance'));

            $ledger = CreditsLedgerRecord::query()->where('user_id', $userId)->latest('id')->firstOrFail();
            $this->assertSame(250, (int) $ledger->delta);
            $this->assertSame(250, (int) $ledger->balance_after);
            $this->assertSame('admin', $ledger->ref_type);
        } finally {
            CreditsLedgerRecord::query()->where('user_id', $userId)->delete();
            CreditBalanceRecord::query()->where('user_id', $userId)->delete();
        }
    }

    public function test_form_pages_render_for_editable_resources(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $user = PlatformUser::query()->forceCreate([
            'name' => 'Форма Юзер', 'email' => 'form+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'free', 'age_confirmed' => false, 'is_admin' => false,
        ]);
        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Форма мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир для формы.', 'system_prompt' => 'Ты — мастер.',
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Форма чат',
        ]);

        try {
            $this->actingAs($admin, 'moonshine')->get("/admin/resource/users/form/{$user->getKey()}")->assertOk();
            $this->actingAs($admin, 'moonshine')->get("/admin/resource/worlds/form/{$world->getKey()}")->assertOk();
            $this->actingAs($admin, 'moonshine')->get("/admin/resource/chats/form/{$chat->getKey()}")->assertOk();
        } finally {
            $chat->forceDelete();
            $world->forceDelete();
            $user->delete();
        }
    }

    public function test_dashboard_shows_charts_and_metrics(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->actingAs($admin, 'moonshine')
            ->get('/admin')
            ->assertOk()
            ->assertSee('AI-запросы')
            ->assertSee('Сообщения в чатах')
            ->assertSee('Регистрации')
            ->assertSee('Жалобы по статусам')
            ->assertSee('Тарифы пользователей')
            ->assertSee('moonshine-apexcharts');
    }

    public function test_user_detail_shows_related_stats(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $user = PlatformUser::query()->forceCreate([
            'name' => 'Статс Юзер', 'email' => 'stats+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'pro', 'age_confirmed' => true, 'is_admin' => false,
        ]);
        $persona = UserPersonaRecord::query()->create([
            'user_id' => $user->getKey(), 'name' => 'Тестовая персона', 'details' => 'Для теста.', 'is_default' => true,
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => $user->getKey(), 'world_id' => 1, 'title' => 'Статс-чат '.uniqid(),
        ]);

        try {
            $response = $this->actingAs($admin, 'moonshine')->get("/admin/resource/users/detail/{$user->getKey()}");
            $response->assertOk()
                ->assertSee('Баланс кредитов')
                ->assertSee('Чатов')
                ->assertSee('Персон')
                ->assertSee('Последние чаты')
                ->assertSee($chat->title);
        } finally {
            $chat->forceDelete();
            $persona->delete();
            $user->delete();
        }
    }

    public function test_world_detail_shows_related_stats_and_chats(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Детальный мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир со связями.', 'system_prompt' => 'Ты — мастер.',
        ]);
        $persona = WorldPersonaRecord::query()->create([
            'world_id' => $world->getKey(), 'name' => 'НПС', 'personality' => 'Спокойный.', 'definition' => 'Персона для теста.',
        ]);
        $location = WorldLocationRecord::query()->create([
            'world_id' => $world->getKey(), 'name' => 'Площадь', 'slug' => 'ploshchad-'.uniqid(), 'description' => 'Центр.',
        ]);
        $lore = WorldLoreRecord::query()->create([
            'world_id' => $world->getKey(), 'title' => 'Закон', 'content' => 'Так заведено.',
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Чат мира '.uniqid(),
        ]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/worlds/detail/{$world->getKey()}")
                ->assertOk()
                ->assertSee('Персон')
                ->assertSee('Локаций')
                ->assertSee('Лор-записей')
                ->assertSee('Чаты мира')
                ->assertSee($chat->title);
        } finally {
            $chat->forceDelete();
            $lore->delete();
            $location->delete();
            $persona->delete();
            $world->forceDelete();
        }
    }

    public function test_credits_index_shows_current_balance_and_report_detail_actions(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();
        $userId = random_int(100000, 999999);

        $balance = CreditBalanceRecord::query()->create(['user_id' => $userId, 'balance' => 4242]);
        $ledger = CreditsLedgerRecord::query()->create([
            'user_id' => $userId, 'delta' => 42, 'reason' => 'тест', 'ref_type' => 'admin',
            'ref_id' => null, 'balance_after' => 4242,
        ]);
        $report = ReportRecord::query()->create([
            'reporter_id' => 1, 'subject_type' => 'world', 'subject_id' => 1, 'reason' => 'spam', 'status' => 'open',
        ]);

        try {
            $this->assertSame(4242, $ledger->user_balance);

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/credits/index')
                ->assertOk()
                ->assertSee('Текущий баланс');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/reports/detail/{$report->getKey()}")
                ->assertOk()
                ->assertSee('Принять')
                ->assertSee('Отклонить');
        } finally {
            $report->delete();
            $ledger->delete();
            $balance->delete();
        }
    }

    public function test_moderator_is_read_only_and_cannot_see_admin_menu(): void
    {
        $this->seed();
        $role = MoonshineUserRole::query()->where('name', 'Moderator')->firstOrFail();
        $moderator = AdminUser::create([
            'name' => 'Модератор',
            'email' => 'moderator+'.uniqid().'@demo.local',
            'password' => 'password123',
            'moonshine_user_role_id' => $role->id,
        ]);
        $user = PlatformUser::query()->forceCreate([
            'name' => 'Цель', 'email' => 'target+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'free', 'age_confirmed' => false, 'is_admin' => false,
        ]);

        try {
            $this->actingAs($moderator, 'moonshine')
                ->get('/admin')
                ->assertOk()
                ->assertDontSee('Администраторы')
                ->assertSee('Жалобы');

            $this->actingAs($moderator, 'moonshine')
                ->get('/admin/resource/reports/index')
                ->assertOk();

            $this->actingAs($moderator, 'moonshine')
                ->get("/admin/resource/users/form/{$user->getKey()}")
                ->assertForbidden();

            $this->actingAs($moderator, 'moonshine')
                ->post("/admin-manage/users/{$user->getKey()}/plan")
                ->assertForbidden();

            Http::fake(['http://chat-service:8000/*' => Http::response(['data' => ['status' => 'ok']], 200)]);
            $this->actingAs($moderator, 'moonshine')
                ->post('/admin-moderation/reports/3/approve')
                ->assertRedirect();
        } finally {
            $user->delete();
            $moderator->delete();
        }
    }

    public function test_user_update_purges_chat_service_cache(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();
        Http::fake(['http://chat-service:8000/*' => Http::response(['data' => ['forgotten' => true]], 200)]);

        $user = PlatformUser::query()->forceCreate([
            'name' => 'Кэш Юзер', 'email' => 'cache+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'free', 'age_confirmed' => false, 'is_admin' => false,
        ]);

        try {
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/users/{$user->getKey()}/plan")->assertRedirect();

            Http::assertSent(fn ($request): bool => $request->method() === 'DELETE'
                && str_ends_with($request->url(), "/api/v1/internal/users/{$user->getKey()}/cache"));
        } finally {
            $user->delete();
        }
    }

    public function test_activity_log_records_admin_actions(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();
        $user = PlatformUser::query()->forceCreate([
            'name' => 'Аудит Юзер', 'email' => 'audit+'.uniqid().'@demo.local', 'password' => 'x',
            'plan' => 'free', 'age_confirmed' => false, 'is_admin' => false,
        ]);

        try {
            $this->actingAs($admin, 'moonshine')->post("/admin-manage/users/{$user->getKey()}/plan")->assertRedirect();

            $this->assertDatabaseHas('admin_activity', [
                'user_id' => $admin->getKey(),
                'action' => 'updated',
                'subject_id' => $user->getKey(),
            ]);

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/activity/index')
                ->assertOk()
                ->assertSee('Изменён пользователь');
        } finally {
            AdminActivity::query()->delete();
            $user->delete();
        }
    }

    public function test_health_and_system_info_pages_render(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        Cache::flush();
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->actingAs($admin, 'moonshine')
            ->get('/admin/page/health')
            ->assertOk()
            ->assertSee('Здоровы:')
            ->assertSee('БД админки')
            ->assertSee('Базы данных')
            ->assertSee('Очередь и воркеры');

        $adminDb = app(SystemHealth::class)->checkByKey('db_admin');
        $this->assertSame(SystemHealth::OK, $adminDb['status'], 'Подключение админ-БД должно быть здоровым');

        $this->actingAs($admin, 'moonshine')
            ->get('/admin/page/system-info')
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('AI-оркестратор');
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

    public function test_roles_page_is_allowed_and_ui_is_russian(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $this->actingAs($admin, 'moonshine')
            ->get('/admin/resource/roles/index')
            ->assertOk()
            ->assertSee('Создать')
            ->assertSee('Название');
    }

    public function test_index_pages_have_no_object_actions_while_details_do(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Список мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир для проверки списков.', 'system_prompt' => 'Ты — мастер.',
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Список чат',
        ]);
        $report = ReportRecord::query()->create([
            'reporter_id' => 1, 'subject_type' => 'world', 'subject_id' => $world->getKey(),
            'reason' => 'spam', 'status' => 'open',
        ]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/worlds/index')
                ->assertOk()
                ->assertDontSee('Переключить доступ')
                ->assertDontSee('Переключить избранное');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/worlds/detail/{$world->getKey()}")
                ->assertOk()
                ->assertSee('Редактировать')
                ->assertSee('Переключить доступ')
                ->assertSee('Переключить 18+')
                ->assertSee('Переключить избранное');

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/chats/index')
                ->assertOk()
                ->assertDontSee('Переключить архив');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/chats/detail/{$chat->getKey()}")
                ->assertOk()
                ->assertSee('Переключить закрепление')
                ->assertSee('Переключить архив')
                ->assertSee('Удалить');

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/reports/index')
                ->assertOk()
                ->assertDontSee('Вернуть в работу');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/reports/detail/{$report->getKey()}")
                ->assertOk()
                ->assertSee('Принять')
                ->assertSee('Отклонить');
        } finally {
            $report->delete();
            $chat->forceDelete();
            $world->forceDelete();
        }
    }

    public function test_statuses_and_labels_render_in_russian(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Русский мир '.uniqid(), 'genre' => 'horror',
            'description' => 'Мир для проверки подписей.', 'system_prompt' => 'Ты — мастер.',
            'visibility' => 'unlisted', 'nsfw' => true,
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Русский чат',
        ]);
        $report = ReportRecord::query()->create([
            'reporter_id' => 1, 'subject_type' => 'world', 'subject_id' => $world->getKey(),
            'reason' => 'spam', 'status' => 'rejected',
        ]);
        $moderation = ModerationRecord::query()->create([
            'chat_id' => $chat->getKey(), 'message_id' => null, 'flag' => 'sexual', 'score' => 0.9, 'action' => 'block',
        ]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/worlds/index')
                ->assertOk()
                ->assertSee('Хоррор')
                ->assertSee('По ссылке');

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/reports/index')
                ->assertOk()
                ->assertSee('Отклонена');

            $this->actingAs($admin, 'moonshine')
                ->get('/admin/resource/moderations/index')
                ->assertOk()
                ->assertSee('Сексуальное')
                ->assertSee('Заблокировано');
        } finally {
            $moderation->delete();
            $report->delete();
            $chat->forceDelete();
            $world->forceDelete();
        }
    }

    public function test_new_detail_pages_render_for_log_resources(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Лог мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир для проверки логов.', 'system_prompt' => 'Ты — мастер.',
        ]);
        $chat = ChatRecord::query()->create([
            'user_id' => 1, 'world_id' => $world->getKey(), 'title' => 'Лог чат',
        ]);
        $moderation = ModerationRecord::query()->create([
            'chat_id' => $chat->getKey(), 'message_id' => null, 'flag' => 'spam', 'score' => 0.5, 'action' => 'warn',
        ]);
        $aiRequest = AiRequestRecord::query()->forceCreate([
            'chat_id' => $chat->getKey(), 'provider' => 'fake', 'model' => 'fake-model', 'purpose' => 'reply',
            'tokens_in' => 10, 'tokens_out' => 20, 'latency_ms' => 42, 'status' => 'error', 'error' => 'Таймаут провайдера',
        ]);
        $ledger = CreditsLedgerRecord::query()->create([
            'user_id' => 1, 'delta' => 100, 'reason' => 'тест', 'ref_type' => 'admin', 'ref_id' => null, 'balance_after' => 100,
        ]);
        $activity = AdminActivity::query()->create([
            'user_id' => $admin->getKey(), 'user_name' => 'Админ', 'action' => 'credits_topup',
            'subject_type' => WorldRecord::class, 'subject_id' => 5, 'description' => 'Начислено 100 кредитов',
            'ip' => '127.0.0.1', 'meta' => ['amount' => 100],
        ]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/moderations/detail/{$moderation->getKey()}")
                ->assertOk()
                ->assertSee('Текст сообщения')
                ->assertSee('Предупреждение')
                ->assertSee('Открыть чат');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/ai-requests/detail/{$aiRequest->getKey()}")
                ->assertOk()
                ->assertSee('Латентность, мс')
                ->assertSee('Таймаут провайдера');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/credits/detail/{$ledger->getKey()}")
                ->assertOk()
                ->assertSee('Баланс после')
                ->assertSee('Администратор');

            $this->actingAs($admin, 'moonshine')
                ->get("/admin/resource/activity/detail/{$activity->getKey()}")
                ->assertOk()
                ->assertSee('Начисление кредитов')
                ->assertSee('Мир #5');
        } finally {
            $activity->delete();
            $ledger->delete();
            $aiRequest->delete();
            $moderation->delete();
            $chat->forceDelete();
            $world->forceDelete();
        }
    }

    public function test_world_delete_action_calls_world_service_and_logs(): void
    {
        $this->seed();
        $admin = AdminUser::where('email', 'admin@demo.local')->firstOrFail();

        $world = WorldRecord::query()->create([
            'owner_id' => 1, 'title' => 'Удаляемый мир '.uniqid(), 'genre' => 'fantasy',
            'description' => 'Мир для удаления.', 'system_prompt' => 'Ты — мастер.',
        ]);

        Http::fake(['http://world-service:8000/*' => Http::response(['data' => ['deleted' => true, 'chats_deleted' => 2]])]);

        try {
            $this->actingAs($admin, 'moonshine')
                ->delete("/admin-manage/worlds/{$world->getKey()}")
                ->assertRedirect();

            Http::assertSent(fn ($request): bool => $request->method() === 'DELETE'
                && str_ends_with($request->url(), "/api/v1/internal/worlds/{$world->getKey()}"));

            $this->assertDatabaseHas('admin_activity', ['action' => 'world_deleted']);
        } finally {
            $world->forceDelete();
        }
    }
}
