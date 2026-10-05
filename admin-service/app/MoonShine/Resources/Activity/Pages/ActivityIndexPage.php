<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Activity\Pages;

use App\MoonShine\Resources\Activity\ActivityResource;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<ActivityResource>
 */
final class ActivityIndexPage extends IndexPage
{
    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
            Text::make('Кто', 'user_name')->sortable(),
            Text::make('Действие', 'action')
                ->badge(fn (string $value): Color => match ($value) {
                    'created' => Color::SUCCESS,
                    'updated' => Color::PRIMARY,
                    'deleted' => Color::ERROR,
                    'report_approved' => Color::WARNING,
                    'report_rejected' => Color::ERROR,
                    'report_reopened' => Color::INFO,
                    'credits_topup' => Color::SUCCESS,
                    'password_reset' => Color::WARNING,
                    'cache_cleared' => Color::SECONDARY,
                    default => Color::GRAY,
                }),
            Text::make('Объект', 'subject_label'),
            Text::make('Описание', 'description'),
            Text::make('IP', 'ip'),
        ];
    }

    protected function filters(): iterable
    {
        return [
            DateRange::make('Период', 'created_at')->nullable(),
            Text::make('Кто', 'user_name')->nullable(),
            Select::make('Действие', 'action')
                ->options([
                    'created' => 'Создание',
                    'updated' => 'Изменение',
                    'deleted' => 'Удаление',
                    'report_approved' => 'Жалоба принята',
                    'report_rejected' => 'Жалоба отклонена',
                    'report_reopened' => 'Жалоба возвращена',
                    'credits_topup' => 'Начисление кредитов',
                    'password_reset' => 'Сброс пароля',
                    'cache_cleared' => 'Очистка кеша',
                ])
                ->nullable(),
        ];
    }
}
