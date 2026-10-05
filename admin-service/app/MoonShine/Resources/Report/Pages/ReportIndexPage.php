<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Report\Pages;

use App\Models\ReportRecord;
use App\MoonShine\Resources\Report\ReportResource;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<ReportResource>
 */
final class ReportIndexPage extends IndexPage
{
    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),

            Text::make('Объект', 'subject_type')
                ->badge(fn (string $value): Color => match ($value) {
                    'world' => Color::INFO,
                    'chat' => Color::PRIMARY,
                    'message' => Color::SECONDARY,
                    default => Color::GRAY,
                }),

            Number::make('ID объекта', 'subject_id'),

            Text::make('Причина', 'reason'),

            Text::make('Статус', 'status')
                ->badge(fn (string $value): Color => match ($value) {
                    'open' => Color::WARNING,
                    'approved' => Color::SUCCESS,
                    'rejected' => Color::ERROR,
                    default => Color::GRAY,
                }),

            Date::make('Создана', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Статус', 'status')
                ->options(['open' => 'Открыта', 'approved' => 'Принята', 'rejected' => 'Отклонена'])
                ->nullable(),
            Select::make('Объект', 'subject_type')
                ->options(['world' => 'Мир', 'chat' => 'Чат', 'message' => 'Сообщение'])
                ->nullable(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Принять')
                ->setUrl(fn (ReportRecord $item): string => route('admin.reports.approve', $item->getKey()))
                ->withConfirm('Принять жалобу?', 'Контент будет скрыт, статус — «принята».', 'Принять', method: HttpMethod::POST)
                ->success()
                ->icon('check')
                ->canSee(fn (ReportRecord $item): bool => $item->status === 'open'),

            ActionButton::make('Отклонить')
                ->setUrl(fn (ReportRecord $item): string => route('admin.reports.reject', $item->getKey()))
                ->withConfirm('Отклонить жалобу?', 'Скрытие будет пересчитано, статус — «отклонена».', 'Отклонить', method: HttpMethod::POST)
                ->error()
                ->icon('x-mark')
                ->canSee(fn (ReportRecord $item): bool => $item->status === 'open'),
        );
    }
}
