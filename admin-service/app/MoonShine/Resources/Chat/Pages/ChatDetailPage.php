<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat\Pages;

use App\Models\PlatformUser;
use App\Models\WorldRecord;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * @extends DetailPage<ChatResource>
 */
final class ChatDetailPage extends DetailPage
{
    public function getUriKey(): string
    {
        return 'detail';
    }

    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make('Название', 'title'),

            BelongsTo::make(
                'Мир',
                'world',
                formatted: static fn (?WorldRecord $model): string => $model?->title ?? '—',
                resource: WorldResource::class,
            ),

            BelongsTo::make(
                'Владелец',
                'user',
                formatted: static fn (?PlatformUser $model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Text::make('Закреплён', 'is_pinned')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::PRIMARY : Color::GRAY),
            Text::make('Архив', 'is_archived')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::WARNING : Color::GRAY),

            Number::make('Локация', 'current_location_id'),
            Number::make('Сообщений', 'messages_count'),
            Text::make('Последнее сообщение', 'last_message_snippet'),
            Textarea::make('Саммари', 'summary'),

            Date::make('Последнее сообщение', 'last_message_at')->format('d.m.Y H:i'),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i'),
        ];
    }
}
