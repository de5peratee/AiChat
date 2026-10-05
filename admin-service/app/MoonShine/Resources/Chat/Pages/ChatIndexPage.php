<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat\Pages;

use App\Models\PlatformUser;
use App\Models\WorldRecord;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<ChatResource>
 */
final class ChatIndexPage extends IndexPage
{
    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),

            Text::make('Название', 'title')->sortable(),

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

            Date::make('Последнее сообщение', 'last_message_at')->format('d.m.Y H:i')->sortable(),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Закреплён', 'is_pinned')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
        ];
    }
}
