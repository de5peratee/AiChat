<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World\Pages;

use App\Models\PlatformUser;
use App\Models\WorldRecord;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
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
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * Карточка мира: полные данные + быстрые действия (редактирование, доступ, 18+, избранное).
 *
 * @extends DetailPage<WorldResource>
 */
final class WorldDetailPage extends DetailPage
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
            Text::make('Название', 'title'),
            Text::make('Слоган', 'tagline'),

            BelongsTo::make(
                'Владелец',
                'owner',
                formatted: static fn (?PlatformUser $model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Text::make('Жанр', 'genre')
                ->changePreview(fn (string $value): string => $this->worldGenre($value))
                ->badge(fn (string $value): Color => $this->worldGenreColor($value)),
            Text::make('Доступ', 'visibility')
                ->changePreview(fn (string $value): string => $this->worldVisibility($value))
                ->badge(fn (string $value): Color => $this->worldVisibilityColor($value)),
            Text::make('18+', 'nsfw')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::ERROR : Color::GRAY),
            Text::make('Избранное', 'is_featured')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::PRIMARY : Color::GRAY),

            Number::make('Чатов', 'chats_count'),
            Number::make('Персон', 'personas_count'),
            Number::make('Локаций', 'locations_count'),
            Number::make('Лор-записей', 'lore_count'),
            Text::make('Обложка (ссылка)', 'cover_image_url'),
            Preview::make('Превью обложки', 'cover_image_url')->image(),
            Textarea::make('Описание', 'description'),
            Textarea::make('Чаты мира', 'chats_list')->readonly(),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Редактировать')
                ->setUrl(fn (WorldRecord $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'worlds',
                    'pageUri' => 'form',
                    'resourceItem' => $item->getKey(),
                ]))
                ->primary()
                ->icon('pencil-square'),

            ActionButton::make('Переключить доступ')
                ->setUrl(fn (WorldRecord $item): string => route('admin.worlds.visibility', $item->getKey()))
                ->withConfirm('Изменить доступ?', 'Публичный ↔ Приватный.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('eye'),

            ActionButton::make('Переключить 18+')
                ->setUrl(fn (WorldRecord $item): string => route('admin.worlds.nsfw', $item->getKey()))
                ->withConfirm('Изменить метку 18+?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('shield-exclamation'),

            ActionButton::make('Удалить мир')
                ->setUrl(fn (WorldRecord $item): string => route('admin.worlds.destroy', $item->getKey()))
                ->withConfirm('Удалить мир?', 'Мир будет удалён вместе со всеми чатами (soft delete). Действие необратимо из панели.', 'Удалить', method: HttpMethod::DELETE)
                ->error()
                ->icon('trash'),

            ActionButton::make('Переключить избранное')
                ->setUrl(fn (WorldRecord $item): string => route('admin.worlds.featured', $item->getKey()))
                ->withConfirm('Изменить избранное?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('star'),
        );
    }
}
