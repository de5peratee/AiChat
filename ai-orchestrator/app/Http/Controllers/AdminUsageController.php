<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AiRequest;
use App\Models\CreditsLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Админ-аналитика (TICKET-023, паттерн Open WebUI analytics):
 * токены по дням и purpose, движения кредитов, топ-5 юзеров по тратам.
 * Агрегаты одним SQL (GROUP BY date), кэш 5 минут. Доступ — только админ (заголовок от gateway).
 */
final class AdminUsageController extends Controller
{
    public function usage(Request $request): JsonResponse
    {
        if ($request->header('X-User-Is-Admin') !== '1') {
            abort(403);
        }

        $validated = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
        ]);
        $from = $validated['from'] ?? now()->subDays(14)->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        $data = Cache::remember("usage:{$from}:{$to}", 300, function () use ($from, $to): array {
            $requests = AiRequest::query()
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw('date(created_at) as day, purpose, count(*) as requests, coalesce(sum(tokens_in),0) as tokens_in, coalesce(sum(tokens_out),0) as tokens_out')
                ->groupByRaw('date(created_at), purpose')
                ->orderBy('day')
                ->orderBy('purpose')
                ->get();

            $credits = CreditsLedger::query()
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw('date(created_at) as day, coalesce(sum(delta),0) as delta')
                ->groupByRaw('date(created_at)')
                ->pluck('delta', 'day');

            $topUsers = CreditsLedger::query()
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->where('delta', '<', 0)
                ->selectRaw('user_id, sum(delta) as spent')
                ->groupBy('user_id')
                ->orderBy('spent')
                ->limit(5)
                ->get()
                ->map(fn ($row): array => ['user_id' => (int) $row->user_id, 'spent' => abs((int) $row->spent)]);

            return [
                'from' => $from,
                'to' => $to,
                'days' => $requests->groupBy('day')->map(fn ($rows, $day): array => [
                    'day' => (string) $day,
                    'credits_delta' => (int) ($credits[$day] ?? 0),
                    'by_purpose' => $rows->map(fn ($row): array => [
                        'purpose' => (string) $row->purpose,
                        'requests' => (int) $row->requests,
                        'tokens_in' => (int) $row->tokens_in,
                        'tokens_out' => (int) $row->tokens_out,
                    ])->values(),
                ])->values(),
                'top_users' => $topUsers,
            ];
        });

        return response()->json(['data' => $data]);
    }
}
