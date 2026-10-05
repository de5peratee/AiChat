<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Report\Pages;

use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\Report\ReportResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * Список жалоб — только данные и фильтры, действия доступны в карточке.
 *
 * @extends IndexPage<ReportResource>
 */
final class ReportIndexPage extends IndexPage
{
    use TranslatesAdminValues;

    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),

            Text::make('Объект', 'subject_label')->badge(Color::INFO),

            BelongsTo::make(
                'Автор жалобы',
                'reporter',
                formatted: static fn ($model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Text::make('Причина', 'reason'),

            Text::make('Статус', 'status')
                ->changePreview(fn (string $value): string => $this->reportStatus($value))
                ->badge(fn (string $value): Color => $this->reportStatusColor($value)),

            Date::make('Создана', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            DateRange::make('Создана', 'created_at')->nullable(),

            Select::make('Статус', 'status')
                ->options(['open' => 'Открыта', 'approved' => 'Принята', 'rejected' => 'Отклонена'])
                ->nullable(),
            Select::make('Объект', 'subject_type')
                ->options(['world' => 'Мир', 'chat' => 'Чат', 'message' => 'Сообщение'])
                ->nullable(),
        ];
    }
}
