<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<WorldResource>
 */
final class WorldIndexPage extends IndexPage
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
                'Владелец',
                'owner',
                formatted: static fn (?PlatformUser $model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Text::make('Жанр', 'genre')
                ->badge(fn (string $value): Color => match ($value) {
                    'fantasy' => Color::PRIMARY,
                    'scifi' => Color::INFO,
                    'cyberpunk' => Color::SECONDARY,
                    'horror' => Color::ERROR,
                    'romance' => Color::PINK,
                    default => Color::GRAY,
                }),

            Text::make('Доступ', 'visibility')
                ->badge(fn (string $value): Color => match ($value) {
                    'public' => Color::SUCCESS,
                    'unlisted' => Color::WARNING,
                    default => Color::GRAY,
                }),

            Text::make('18+', 'nsfw')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::ERROR : Color::GRAY),

            Text::make('Избранное', 'is_featured')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::PRIMARY : Color::GRAY),

            Number::make('Чатов', 'chats_count'),
            Number::make('Персон', 'personas_count'),
            Number::make('Локаций', 'locations_count'),
            Number::make('Лор', 'lore_count'),

            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Жанр', 'genre')
                ->options([
                    'fantasy' => 'Фэнтези', 'scifi' => 'Sci-Fi', 'cyberpunk' => 'Киберпанк',
                    'horror' => 'Хоррор', 'romance' => 'Романтика', 'history' => 'История', 'custom' => 'Свой',
                ])
                ->nullable(),
            Select::make('Доступ', 'visibility')
                ->options(['private' => 'Приватный', 'public' => 'Публичный', 'unlisted' => 'По ссылке'])
                ->nullable(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Доступ')
                ->setUrl(fn ($item): string => route('admin.worlds.visibility', $item->getKey()))
                ->withConfirm('Изменить доступ?', 'Публичный ↔ Приватный.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('eye'),

            ActionButton::make('18+')
                ->setUrl(fn ($item): string => route('admin.worlds.nsfw', $item->getKey()))
                ->withConfirm('Изменить метку 18+?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('shield-exclamation'),

            ActionButton::make('Избранное')
                ->setUrl(fn ($item): string => route('admin.worlds.featured', $item->getKey()))
                ->withConfirm('Изменить избранное?', null, 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('star'),
        );
    }
}
