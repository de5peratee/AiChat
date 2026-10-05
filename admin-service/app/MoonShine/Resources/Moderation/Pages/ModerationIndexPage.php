<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Moderation\Pages;

use App\Models\ChatRecord;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Moderation\ModerationResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<ModerationResource>
 */
final class ModerationIndexPage extends IndexPage
{
    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(
                'Чат',
                'chat',
                formatted: static fn (?ChatRecord $model): string => $model?->title ?? '—',
                resource: ChatResource::class,
            ),

            Text::make('Сообщение', 'message_label'),
            Text::make('Флаг', 'flag')
                ->badge(fn (string $value): Color => match ($value) {
                    'nsfw' => Color::ERROR,
                    'harm' => Color::ERROR,
                    'spam' => Color::WARNING,
                    default => Color::GRAY,
                }),
            Number::make('Скор', 'score')->step(0.001),
            Text::make('Действие', 'action')
                ->badge(fn (string $value): Color => match ($value) {
                    'block' => Color::ERROR,
                    'flag' => Color::WARNING,
                    default => Color::SUCCESS,
                }),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Действие', 'action')
                ->options(['allow' => 'Пропущено', 'flag' => 'Помечено', 'block' => 'Заблокировано'])
                ->nullable(),
        ];
    }
}
