<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CreditBalance;
use App\Models\CreditsLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Кредиты: стартовый баланс из конфига, списание в транзакции
 * с блокировкой строки (SELECT ... FOR UPDATE), журнал с balance_after.
 * При нехватке — не блокируем (MVP), пишем лог overdraft_mvp (TODO v2-block).
 */
final class CreditsService
{
    public function spend(int $userId, int $delta, string $reason, ?string $refType, ?int $refId): int
    {
        return DB::transaction(function () use ($userId, $delta, $reason, $refType, $refId): int {
            CreditBalance::firstOrCreate(
                ['user_id' => $userId],
                ['balance' => (int) config('ai.start_balance', 1000)],
            );
            /** @var CreditBalance $account */
            $account = CreditBalance::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            // Идемпотентность по (ref_type, ref_id): повторный спенд по тому же объекту не двоит.
            if ($refType !== null && $refId !== null) {
                $existing = CreditsLedger::where('ref_type', $refType)
                    ->where('ref_id', $refId)
                    ->where('delta', $delta)
                    ->first();
                if ($existing !== null) {
                    return (int) $existing->balance_after;
                }
            }

            $newBalance = $account->balance + $delta;
            if ($newBalance < 0) {
                // TODO v2-block: честный отказ при отрицательном балансе (после биллинга)
                Log::warning('credits.overdraft_mvp', ['user_id' => $userId, 'balance' => $newBalance, 'reason' => $reason]);
            }
            $account->update(['balance' => $newBalance, 'updated_at' => now()]);

            CreditsLedger::create([
                'user_id' => $userId,
                'delta' => $delta,
                'reason' => $reason,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'balance_after' => $newBalance,
            ]);

            return $newBalance;
        });
    }

    public function balance(int $userId): int
    {
        return (int) (CreditBalance::where('user_id', $userId)->value('balance')
            ?? (int) config('ai.start_balance', 1000));
    }
}
