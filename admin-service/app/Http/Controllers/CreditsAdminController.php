<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Models\CreditBalanceRecord;
use App\Models\CreditsLedgerRecord;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

final class CreditsAdminController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(private readonly AdminActivityLogger $logger) {}

    /** Ручное начисление кредитов пользователю (баланс + запись в журнал). */
    public function topUp(Request $request): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            DB::connection('ai_db')->transaction(function () use ($validated): void {
                $balance = CreditBalanceRecord::query()->find($validated['user_id']);
                $newBalance = (int) ($balance?->balance ?? 0) + $validated['amount'];

                CreditBalanceRecord::query()->updateOrCreate(
                    ['user_id' => $validated['user_id']],
                    ['balance' => $newBalance, 'updated_at' => now()],
                );

                CreditsLedgerRecord::query()->create([
                    'user_id' => $validated['user_id'],
                    'delta' => $validated['amount'],
                    'reason' => $validated['reason'] ?? 'Ручное начисление администратором',
                    'ref_type' => 'admin',
                    'ref_id' => null,
                    'balance_after' => $newBalance,
                ]);
            });
        } catch (Throwable $e) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Не удалось начислить: '.$e->getMessage()]);
        }

        $this->logger->log('credits_topup', "Начислено {$validated['amount']} кредитов пользователю #{$validated['user_id']}", meta: [
            'user_id' => $validated['user_id'],
            'amount' => $validated['amount'],
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Начислено {$validated['amount']} кредитов пользователю #{$validated['user_id']}",
        ]);
    }
}
