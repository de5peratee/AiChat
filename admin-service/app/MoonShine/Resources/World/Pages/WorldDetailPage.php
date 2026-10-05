<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World\Pages;

use App\Models\PlatformUser;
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
 * @extends DetailPage<WorldResource>
 */
final class WorldDetailPage extends DetailPage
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
            Text::make('Слоган', 'tagline'),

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
            Number::make('Чатов', 'chats_count'),
            Number::make('Персон', 'personas_count'),
            Number::make('Локаций', 'locations_count'),
            Number::make('Лор-записей', 'lore_count'),
            Text::make('Обложка (ссылка)', 'cover_image_url'),
            Textarea::make('Описание', 'description'),
            Textarea::make('Чаты мира', 'chats_list')->readonly(),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i'),
        ];
    }
}
