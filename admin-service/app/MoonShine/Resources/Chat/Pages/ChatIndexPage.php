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
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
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

            Number::make('Сообщений', 'messages_count'),
            Text::make('Последнее сообщение', 'last_message_snippet'),

            Date::make('Активность', 'last_message_at')->format('d.m.Y H:i')->sortable(),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            DateRange::make('Создан', 'created_at')->nullable(),

            Select::make('Закреплён', 'is_pinned')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Пин')
                ->setUrl(fn ($item): string => route('admin.chats.pin', $item->getKey()))
                ->withConfirm('Закрепить/открепить чат?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('bookmark'),

            ActionButton::make('Архив')
                ->setUrl(fn ($item): string => route('admin.chats.archive', $item->getKey()))
                ->withConfirm('Убрать/вернуть из архива?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('archive-box'),

            ActionButton::make('Удалить')
                ->setUrl(fn ($item): string => route('admin.chats.destroy', $item->getKey()))
                ->withConfirm('Удалить чат?', 'Soft delete: данные можно восстановить.', 'Удалить', method: HttpMethod::DELETE)
                ->error()
                ->icon('trash'),
        );
    }
}
