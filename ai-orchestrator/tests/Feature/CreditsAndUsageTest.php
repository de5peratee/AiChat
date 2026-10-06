<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiRequest;
use App\Models\CreditBalance;
use App\Models\CreditsLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreditsAndUsageTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function internal(): array
    {
        return ['X-Internal-Token' => 'test-internal-secret'];
    }

    public function test_spend_writes_ledger_and_balance_after(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->withHeaders($this->internal())->postJson('/api/v1/internal/credits/spend', [
                'user_id' => 2, 'delta' => -1, 'reason' => 'message', 'ref_type' => 'message', 'ref_id' => $i,
            ])->assertOk();
        }

        $this->assertDatabaseHas('credit_balances', ['user_id' => 2, 'balance' => 997]);
        $this->assertSame(997, (int) CreditsLedger::orderByDesc('id')->firstOrFail()->balance_after);
        $this->assertSame(3, CreditsLedger::count());
    }

    public function test_spend_is_idempotent_by_ref(): void
    {
        $payload = ['user_id' => 8, 'delta' => -1, 'reason' => 'message', 'ref_type' => 'message', 'ref_id' => 555];

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/credits/spend', $payload)->assertOk();
        $this->withHeaders($this->internal())->postJson('/api/v1/internal/credits/spend', $payload)->assertOk();

        $this->assertSame(1, CreditsLedger::where('user_id', 8)->where('ref_id', 555)->count());
        $this->assertSame(999, (int) CreditBalance::where('user_id', 8)->value('balance'));
    }

    public function test_overdraft_does_not_block_but_logs(): void
    {
        config(['ai.start_balance' => 5]);

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/credits/spend', [
            'user_id' => 9, 'delta' => -10, 'reason' => 'message',
        ])->assertOk();

        $this->assertDatabaseHas('credit_balances', ['user_id' => 9, 'balance' => -5]);
        $this->assertDatabaseHas('credits_ledger', ['user_id' => 9, 'delta' => -10, 'balance_after' => -5]);
    }

    public function test_spend_requires_internal_token(): void
    {
        $this->postJson('/api/v1/internal/credits/spend', [
            'user_id' => 2, 'delta' => -1, 'reason' => 'message',
        ])->assertForbidden();
    }

    public function test_admin_usage_requires_admin(): void
    {
        $internal = ['X-Internal-Token' => 'test-internal-secret'];

        // Без внутреннего токена — в обход gateway не пройти.
        $this->getJson('/api/v1/admin/usage')->assertForbidden();

        // С токеном, но без админ-флага — 403.
        $this->withHeaders($internal + ['X-User-Is-Admin' => '0'])->getJson('/api/v1/admin/usage')->assertForbidden();
    }

    public function test_admin_usage_aggregates_days_purposes_and_top_users(): void
    {
        AiRequest::create(['provider' => 'fake', 'model' => 'm', 'purpose' => 'reply', 'tokens_in' => 10, 'tokens_out' => 20, 'status' => 'ok', 'created_at' => now()]);
        AiRequest::create(['provider' => 'fake', 'model' => 'm', 'purpose' => 'detect_location', 'tokens_in' => 5, 'tokens_out' => 2, 'status' => 'ok', 'created_at' => now()]);
        CreditsLedger::create(['user_id' => 2, 'delta' => -3, 'reason' => 'message', 'balance_after' => 997, 'created_at' => now()]);
        CreditsLedger::create(['user_id' => 1, 'delta' => -1, 'reason' => 'message', 'balance_after' => 999, 'created_at' => now()]);

        $response = $this->withHeaders([
            'X-Internal-Token' => 'test-internal-secret',
            'X-User-Is-Admin' => '1',
        ])->getJson('/api/v1/admin/usage');

        $response->assertOk()
            ->assertJsonPath('data.top_users.0.user_id', 2)
            ->assertJsonPath('data.top_users.0.spent', 3);

        $byPurpose = collect($response->json('data.days.0.by_purpose'))->keyBy('purpose');
        $this->assertSame(20, (int) $byPurpose['reply']['tokens_out']);
        $this->assertSame(5, (int) $byPurpose['detect_location']['tokens_in']);
    }
}
