<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\MoonShine\Components\HealthSummary;
use App\MoonShine\Components\RecentActivity;
use App\MoonShine\Components\StatCard;
use App\Services\DashboardStats;
use MoonShine\Apexcharts\Components\DonutChartMetric;
use MoonShine\Apexcharts\Components\LineChartMetric;
use MoonShine\Apexcharts\Support\SeriesItem;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Flex;

/**
 * Дашборд: обзор → активность → аналитика → состояние системы → последние действия.
 * Все данные реальные (DashboardStats/SystemHealth), тяжёлые агрегаты кешируются.
 */
#[SkipMenu]
class Dashboard extends Page
{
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
        $stats = app(DashboardStats::class)->all();

        return [
            Box::make('Обзор', [
                Flex::make([
                    StatCard::make(
                        'Пользователи',
                        (string) $stats['users_total'],
                        $stats['users_delta']['text'] ?? null,
                        'новых сегодня: '.$stats['users_new_today'],
                        'users',
                        $stats['users_delta']['positive'] ?? true,
                        route('moonshine.resource.page', ['resourceUri' => 'users', 'pageUri' => 'index']),
                    )->columnSpan(3),

                    StatCard::make(
                        'Новые сегодня',
                        (string) $stats['users_new_today'],
                        null,
                        'за 7 дней: '.$stats['users_new_7'],
                        'user-plus',
                        true,
                        route('moonshine.resource.page', ['resourceUri' => 'users', 'pageUri' => 'index']),
                    )->columnSpan(3),

                    StatCard::make(
                        'AI-запросы сегодня',
                        (string) $stats['ai_today'],
                        $stats['ai_delta']['text'] ?? null,
                        'всего: '.$stats['ai_total'],
                        'cpu-chip',
                        $stats['ai_delta']['positive'] ?? true,
                        route('moonshine.resource.page', ['resourceUri' => 'ai-requests', 'pageUri' => 'index']),
                    )->columnSpan(3),

                    StatCard::make(
                        'Открытые жалобы',
                        (string) $stats['reports_open'],
                        null,
                        'требуют решения',
                        'flag',
                        ! ($stats['reports_open'] > 0),
                        route('moonshine.resource.page', ['resourceUri' => 'reports', 'pageUri' => 'index']),
                    )->columnSpan(3),

                    StatCard::make(
                        'Чаты',
                        (string) $stats['chats_total'],
                        null,
                        'всего диалогов',
                        'chat-bubble-left-right',
                        true,
                        route('moonshine.resource.page', ['resourceUri' => 'chats', 'pageUri' => 'index']),
                    )->columnSpan(3),

                    StatCard::make(
                        'Миры',
                        (string) $stats['worlds_total'],
                        null,
                        'всего вселенных',
                        'globe-alt',
                        true,
                        route('moonshine.resource.page', ['resourceUri' => 'worlds', 'pageUri' => 'index']),
                    )->columnSpan(3),
                ]),
            ]),

            Box::make('Активность, 14 дней', [
                Flex::make([
                    LineChartMetric::make('AI-запросы')
                        ->series([
                            SeriesItem::make('Успешные', $stats['chart_ai_ok'])->color('#1e96fc')->area(),
                            SeriesItem::make('С ошибкой', $stats['chart_ai_error'])->color('#ef4444'),
                        ])
                        ->columnSpan(6),

                    LineChartMetric::make('Сообщения в чатах')
                        ->series([
                            SeriesItem::make('Сообщения', $stats['chart_messages'])->color('#0ea5e9')->area(),
                        ])
                        ->columnSpan(6),

                    LineChartMetric::make('Регистрации')
                        ->series([
                            SeriesItem::make('Новые пользователи', $stats['chart_registrations'])->color('#16a34a')->column(),
                        ])
                        ->columnSpan(6),

                    LineChartMetric::make('Токены (вход/выход)')
                        ->series([
                            SeriesItem::make('Вход', $stats['chart_tokens_in'])->color('#22c55e')->area(),
                            SeriesItem::make('Выход', $stats['chart_tokens_out'])->color('#f59e0b'),
                        ])
                        ->columnSpan(6),
                ]),
            ]),

            Box::make('Аналитика', [
                Flex::make([
                    DonutChartMetric::make('Жалобы по статусам')
                        ->values($stats['reports_by_status'])
                        ->columnSpan(4),

                    DonutChartMetric::make('Тарифы пользователей')
                        ->values($stats['plans'])
                        ->columnSpan(4),

                    LineChartMetric::make('Топ-5 миров по чатам')
                        ->series([
                            SeriesItem::make('Чатов', $stats['top_worlds'])->color('#2563eb')->column(),
                        ])
                        ->withoutSortKeys()
                        ->columnSpan(4),
                ]),
            ]),

            Box::make('Состояние системы', [
                HealthSummary::make(),
            ]),

            Box::make('Последние действия', [
                RecentActivity::make(8),
                Flex::make([
                    ActionButton::make('Весь журнал', route('moonshine.resource.page', ['resourceUri' => 'activity', 'pageUri' => 'index']))
                        ->secondary()
                        ->icon('clock'),
                ], justifyAlign: 'start'),
            ]),
        ];
    }
}
