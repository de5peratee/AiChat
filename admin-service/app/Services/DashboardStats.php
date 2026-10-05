<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\MessageRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Агрегаты для дашборда: показатели, динамика, графики, топы.
 * Всё считается по реальным данным и кешируется на минуту (тяжёлые COUNT).
 */
final class DashboardStats
{
    private const TTL = 60;

    private const CHART_DAYS = 14;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember('admin.dashboard', self::TTL, fn (): array => $this->compute());
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(): array
    {
        $usersTotal = PlatformUser::query()->count();
        $newToday = PlatformUser::query()->where('created_at', '>=', now()->startOfDay())->count();
        $new7 = PlatformUser::query()->where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $prev7 = PlatformUser::query()
            ->whereBetween('created_at', [now()->subDays(13)->startOfDay(), now()->subDays(7)->startOfDay()])
            ->count();

        $aiToday = AiRequestRecord::query()->where('created_at', '>=', now()->startOfDay())->count();
        $aiYesterday = AiRequestRecord::query()
            ->whereBetween('created_at', [now()->subDay()->startOfDay(), now()->startOfDay()])
            ->count();

        return [
            'users_total' => $usersTotal,
            'users_new_today' => $newToday,
            'users_new_7' => $new7,
            'users_delta' => $this->delta($new7, $prev7, 'за 7 дней'),
            'ai_total' => AiRequestRecord::query()->count(),
            'ai_today' => $aiToday,
            'ai_delta' => $this->delta($aiToday, $aiYesterday, 'к вчера'),
            'chats_total' => ChatRecord::query()->count(),
            'worlds_total' => WorldRecord::query()->count(),
            'reports_open' => ReportRecord::query()->where('status', 'open')->count(),

            'chart_ai_ok' => $this->countsByDay(AiRequestRecord::query()->where('status', 'ok')),
            'chart_ai_error' => $this->countsByDay(AiRequestRecord::query()->where('status', 'error')),
            'chart_tokens_in' => $this->sumByDay(AiRequestRecord::query(), 'tokens_in'),
            'chart_tokens_out' => $this->sumByDay(AiRequestRecord::query(), 'tokens_out'),
            'chart_messages' => $this->countsByDay(MessageRecord::query()),
            'chart_registrations' => $this->countsByDay(PlatformUser::query()),

            'reports_by_status' => [
                'Открытые' => ReportRecord::query()->where('status', 'open')->count(),
                'Принятые' => ReportRecord::query()->where('status', 'approved')->count(),
                'Отклонённые' => ReportRecord::query()->where('status', 'rejected')->count(),
            ],
            'plans' => [
                'Free' => PlatformUser::query()->where('plan', 'free')->count(),
                'Pro' => PlatformUser::query()->where('plan', 'pro')->count(),
            ],
            'top_worlds' => $this->topWorlds(),
        ];
    }

    /**
     * Строка динамики: «+8.4% за 7 дней» или null, если сравнивать не с чем.
     */
    private function delta(int $current, int $previous, string $label): ?array
    {
        if ($previous === 0) {
            return $current > 0 ? ['text' => "новое · {$label}", 'positive' => true] : null;
        }

        $percent = round(($current - $previous) / $previous * 100, 1);

        return [
            'text' => ($percent >= 0 ? '+' : '').$percent.'% '.$label." ({$current} против {$previous})",
            'positive' => $percent >= 0,
        ];
    }

    /**
     * @param  Builder<*>  $query
     * @return array<string, int>
     */
    private function countsByDay(Builder $query): array
    {
        $raw = (clone $query)
            ->where('created_at', '>=', now()->subDays(self::CHART_DAYS - 1)->startOfDay())
            ->selectRaw("to_char(created_at, 'YYYY-MM-DD') as day, count(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        return $this->fillDays(fn (string $day): int => (int) ($raw[$day] ?? 0));
    }

    /**
     * @param  Builder<*>  $query
     * @return array<string, int>
     */
    private function sumByDay(Builder $query, string $column): array
    {
        $raw = (clone $query)
            ->where('created_at', '>=', now()->subDays(self::CHART_DAYS - 1)->startOfDay())
            ->selectRaw("to_char(created_at, 'YYYY-MM-DD') as day, sum({$column}) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        return $this->fillDays(fn (string $day): int => (int) ($raw[$day] ?? 0));
    }

    /**
     * @param  callable(string): int  $value
     * @return array<string, int>
     */
    private function fillDays(callable $value): array
    {
        $series = [];
        for ($i = self::CHART_DAYS - 1; $i >= 0; $i--) {
            $day = now()->subDays($i)->format('Y-m-d');
            $series[$day] = $value($day);
        }

        return $series;
    }

    /**
     * @return array<string, int> мир => число чатов (топ-5)
     */
    private function topWorlds(): array
    {
        return WorldRecord::query()
            ->orderByDesc('chats_count')
            ->limit(5)
            ->pluck('chats_count', 'title')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }
}
