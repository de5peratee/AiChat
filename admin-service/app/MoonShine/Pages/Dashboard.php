<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\AiRequestRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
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
                    ->icon('flag')
                    ->iconColor(Color::WARNING)
                    ->columnSpan(3),

                ValueMetric::make('Блокировки')
                    ->value(fn (): int => ModerationRecord::query()->where('action', 'block')->count())
                    ->icon('shield-exclamation')
                    ->iconColor(Color::ERROR)
                    ->columnSpan(3),

                ValueMetric::make('AI-запросы')
                    ->value(fn (): int => AiRequestRecord::query()->count())
                    ->icon('cpu-chip')
                    ->iconColor(Color::PRIMARY)
                    ->columnSpan(3),

                ValueMetric::make('Пользователи')
                    ->value(fn (): int => PlatformUser::query()->count())
                    ->icon('users')
                    ->iconColor(Color::SUCCESS)
                    ->columnSpan(3),
            ]),

            Box::make('Быстрые действия', [
                Flex::make([
                    ActionButton::make('Жалобы', route('moonshine.resource.page', ['resourceUri' => 'reports', 'pageUri' => 'index']))->primary()->icon('flag'),
                    ActionButton::make('Модерация', route('moonshine.resource.page', ['resourceUri' => 'moderations', 'pageUri' => 'index']))->secondary()->icon('shield-exclamation'),
                    ActionButton::make('AI-запросы', route('moonshine.resource.page', ['resourceUri' => 'ai-requests', 'pageUri' => 'index']))->secondary()->icon('cpu-chip'),
                    ActionButton::make('Кредиты', route('moonshine.resource.page', ['resourceUri' => 'credits', 'pageUri' => 'index']))->secondary()->icon('banknotes'),
                    ActionButton::make('Пользователи', route('moonshine.resource.page', ['resourceUri' => 'users', 'pageUri' => 'index']))->secondary()->icon('users'),
                ], justifyAlign: 'start'),
            ]),
        ];
    }
}
