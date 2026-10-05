<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat\Pages;

use App\Models\ChatRecord;
use App\Models\PlatformUser;
use App\Models\WorldRecord;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * Карточка чата: полные данные + действия (редактирование, пин, архив, удаление).
 *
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
            Text::make('В архиве', 'is_archived')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::WARNING : Color::GRAY),

            Number::make('Локация', 'current_location_id'),
            Number::make('Сообщений', 'messages_count'),
            Text::make('Последнее сообщение', 'last_message_snippet'),
            Textarea::make('Саммари', 'summary')->readonly(),

            Date::make('Последнее сообщение', 'last_message_at')->format('d.m.Y H:i'),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Редактировать')
                ->setUrl(fn (ChatRecord $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'chats',
                    'pageUri' => 'form',
                    'resourceItem' => $item->getKey(),
                ]))
                ->primary()
                ->icon('pencil-square'),

            ActionButton::make('Переключить закрепление')
                ->setUrl(fn (ChatRecord $item): string => route('admin.chats.pin', $item->getKey()))
                ->withConfirm('Изменить закрепление?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('bookmark'),

            ActionButton::make('Переключить архив')
                ->setUrl(fn (ChatRecord $item): string => route('admin.chats.archive', $item->getKey()))
                ->withConfirm('Изменить архив?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('archive-box'),

            ActionButton::make('Удалить')
                ->setUrl(fn (ChatRecord $item): string => route('admin.chats.destroy', $item->getKey()))
                ->withConfirm('Удалить чат?', 'Soft delete: данные можно восстановить.', 'Удалить', method: HttpMethod::DELETE)
                ->error()
                ->icon('trash'),
        );
    }
}
