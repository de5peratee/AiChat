<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Report\Pages;

use App\MoonShine\Resources\Report\ReportResource;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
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
            Text::make('Объект', 'subject_type')
                ->badge(fn (string $value): Color => match ($value) {
                    'world' => Color::INFO,
                    'chat' => Color::PRIMARY,
                    'message' => Color::SECONDARY,
                    default => Color::GRAY,
                }),
            Number::make('ID объекта', 'subject_id'),
            Number::make('Автор жалобы', 'reporter_id'),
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
}
