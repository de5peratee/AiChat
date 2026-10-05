<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Activity\Pages;

use App\MoonShine\Resources\Activity\ActivityResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * Карточка записи журнала: полные детали и метаданные действия.
 *
 * @extends DetailPage<ActivityResource>
 */
final class ActivityDetailPage extends DetailPage
{
    use TranslatesAdminValues;

    public function getUriKey(): string
    {
        return 'detail';
    }

    protected function fields(): iterable
    {
        return [
            ID::make(),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i'),
            Text::make('Кто', 'user_name'),
            Text::make('Действие', 'action')
                ->changePreview(fn (string $value): string => $this->activityAction($value))
                ->badge(fn (string $value): Color => $this->activityActionColor($value)),
            Text::make('Объект', 'subject_label'),
            Text::make('Описание', 'description'),
            Text::make('IP', 'ip'),
            Textarea::make('Метаданные', 'meta_text')->readonly(),
        ];
    }
}
