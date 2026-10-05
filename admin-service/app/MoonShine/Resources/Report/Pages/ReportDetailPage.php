<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Report\Pages;

use App\Models\ReportRecord;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\Report\ReportResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * @extends DetailPage<ReportResource>
 */
final class ReportDetailPage extends DetailPage
{
    public function getUriKey(): string
    {
        return 'detail';
    }

    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make('Объект', 'subject_label')->badge(Color::INFO),

            BelongsTo::make(
                'Автор жалобы',
                'reporter',
                formatted: static fn ($model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Text::make('Причина', 'reason'),
            Textarea::make('Детали', 'details'),
            Text::make('Статус', 'status')
                ->badge(fn (string $value): Color => match ($value) {
                    'open' => Color::WARNING,
                    'approved' => Color::SUCCESS,
                    'rejected' => Color::ERROR,
                    default => Color::GRAY,
                }),
            Date::make('Создана', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлена', 'updated_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Открыть объект')
                ->setUrl(fn (ReportRecord $item): string => $item->subject_url ?? '#')
                ->canSee(fn (ReportRecord $item): bool => $item->subject_url !== null)
                ->primary()
                ->icon('arrow-top-right-on-square'),
        );
    }
}
