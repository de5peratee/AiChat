<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use Illuminate\Database\Eloquent\Builder;
use MoonShine\Apexcharts\Components\DonutChartMetric;
use MoonShine\Apexcharts\Components\LineChartMetric;
use MoonShine\Apexcharts\Support\SeriesItem;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;

#[SkipMenu]
class Dashboard extends Page
{
    private const CHART_DAYS = 14;

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            '#' => $this->getTitle(),
        ];
    }

    public function getTitle(): string
    {
        return 'Обзор';
    }

    /**
     * @return list<ComponentContract>
     */
    protected function components(): iterable
    {
        return [
            Flex::make([
                ValueMetric::make('Открытые жалобы')
                    ->value(fn (): int => ReportRecord::query()->where('status', 'open')->count())
                    ->icon('flag')->iconColor(Color::WARNING)->columnSpan(2),
                ValueMetric::make('Блокировки')
                    ->value(fn (): int => ModerationRecord::query()->where('action', 'block')->count())
                    ->icon('shield-exclamation')->iconColor(Color::ERROR)->columnSpan(2),
                ValueMetric::make('Чаты')
                    ->value(fn (): int => ChatRecord::query()->count())
                    ->icon('chat-bubble-left-right')->iconColor(Color::PRIMARY)->columnSpan(2),
                ValueMetric::make('Миры')
                    ->value(fn (): int => WorldRecord::query()->count())
                    ->icon('globe-alt')->iconColor(Color::INFO)->columnSpan(2),
                ValueMetric::make('Пользователи')
                    ->value(fn (): int => PlatformUser::query()->count())
                    ->icon('users')->iconColor(Color::SUCCESS)->columnSpan(2),
                ValueMetric::make('AI-запросы')
                    ->value(fn (): int => AiRequestRecord::query()->count())
                    ->icon('cpu-chip')->iconColor(Color::SECONDARY)->columnSpan(2),
            ]),

            Flex::make([
                LineChartMetric::make('AI-запросы, 14 дней')
                    ->series([
                        SeriesItem::make('Успешные', $this->countsByDay(AiRequestRecord::query()->where('status', 'ok')))
                            ->color('#1e96fc')->area(),
                        SeriesItem::make('С ошибкой', $this->countsByDay(AiRequestRecord::query()->where('status', 'error')))
                            ->color('#ef4444'),
                    ])
                    ->columnSpan(6),

                LineChartMetric::make('Токены, 14 дней')
                    ->series([
                        SeriesItem::make('Вход', $this->sumByDay(AiRequestRecord::query(), 'tokens_in'))
                            ->color('#0ea5e9')->area(),
                        SeriesItem::make('Выход', $this->sumByDay(AiRequestRecord::query(), 'tokens_out'))
                            ->color('#22c55e'),
                    ])
                    ->columnSpan(6),

                LineChartMetric::make('Регистрации, 14 дней')
                    ->series([
                        SeriesItem::make('Новые пользователи', $this->countsByDay(PlatformUser::query()))
                            ->color('#16a34a')->column(),
                    ])
                    ->columnSpan(6),

                DonutChartMetric::make('Жалобы по статусам')
                    ->values([
                        'Открытые' => ReportRecord::query()->where('status', 'open')->count(),
                        'Принятые' => ReportRecord::query()->where('status', 'approved')->count(),
                        'Отклонённые' => ReportRecord::query()->where('status', 'rejected')->count(),
                    ])
                    ->columnSpan(3),

                DonutChartMetric::make('Тарифы')
                    ->values([
                        'Free' => PlatformUser::query()->where('plan', 'free')->count(),
                        'Pro' => PlatformUser::query()->where('plan', 'pro')->count(),
                    ])
                    ->columnSpan(3),
            ]),

            Box::make('Быстрые действия', [
                Flex::make([
                    ActionButton::make('Жалобы', route('moonshine.resource.page', ['resourceUri' => 'reports', 'pageUri' => 'index']))->primary()->icon('flag'),
                    ActionButton::make('Модерация', route('moonshine.resource.page', ['resourceUri' => 'moderations', 'pageUri' => 'index']))->secondary()->icon('shield-exclamation'),
                    ActionButton::make('Чаты', route('moonshine.resource.page', ['resourceUri' => 'chats', 'pageUri' => 'index']))->secondary()->icon('chat-bubble-left-right'),
                    ActionButton::make('Миры', route('moonshine.resource.page', ['resourceUri' => 'worlds', 'pageUri' => 'index']))->secondary()->icon('globe-alt'),
                    ActionButton::make('Пользователи', route('moonshine.resource.page', ['resourceUri' => 'users', 'pageUri' => 'index']))->secondary()->icon('users'),
                    ActionButton::make('AI-запросы', route('moonshine.resource.page', ['resourceUri' => 'ai-requests', 'pageUri' => 'index']))->secondary()->icon('cpu-chip'),
                    ActionButton::make('Кредиты', route('moonshine.resource.page', ['resourceUri' => 'credits', 'pageUri' => 'index']))->secondary()->icon('banknotes'),
                ], justifyAlign: 'start'),
            ]),
        ];
    }

    /**
     * Количество записей по дням за период (непрерывный ряд дат).
     *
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
     * Сумма числовой колонки по дням за период.
     *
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
}
