<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * Список миров — только данные и фильтры, действия доступны в карточке.
 *
 * @extends IndexPage<WorldResource>
 */
final class WorldIndexPage extends IndexPage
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
            Text::make('Название', 'title')->sortable(),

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
            Number::make('Лор', 'lore_count'),

            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Жанр', 'genre')
                ->options([
                    'fantasy' => 'Фэнтези', 'scifi' => 'Фантастика', 'cyberpunk' => 'Киберпанк',
                    'horror' => 'Хоррор', 'romance' => 'Романтика', 'history' => 'История', 'custom' => 'Свой',
                ])
                ->nullable(),
            Select::make('Доступ', 'visibility')
                ->options(['private' => 'Приватный', 'public' => 'Публичный', 'unlisted' => 'По ссылке'])
                ->nullable(),
            Select::make('18+', 'nsfw')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
            Select::make('Избранное', 'is_featured')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
        ];
    }
}
