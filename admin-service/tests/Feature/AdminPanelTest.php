<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiRequestRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Services\ReportModerator;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class AdminPanelTest extends TestCase
{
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
