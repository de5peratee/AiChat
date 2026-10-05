<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CreditsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Внутренние кредиты (TICKET-023): вызов из chat-service при отправке сообщения. */
final class InternalCreditsController extends Controller
{
    public function __construct(private readonly CreditsService $credits) {}

    public function spend(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'delta' => ['required', 'integer', 'between:-1000,1000', 'not_in:0'],
            'reason' => ['required', 'string', 'max:100'],
            'ref_type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'ref_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $balance = $this->credits->spend(
            (int) $validated['user_id'],
            (int) $validated['delta'],
            (string) $validated['reason'],
            $validated['ref_type'] ?? null,
            isset($validated['ref_id']) ? (int) $validated['ref_id'] : null,
        );

        return response()->json(['data' => ['balance_after' => $balance]]);
    }
}
