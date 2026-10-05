<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Moderation\Pages;

use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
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
 * Журнал срабатываний модератора: что и почему поймано.
 *
 * @extends IndexPage<ModerationResource>
 */
final class ModerationIndexPage extends IndexPage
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

            BelongsTo::make(
                'Чат',
                'chat',
                formatted: static fn ($model): string => $model?->title ?? '—',
                resource: ChatResource::class,
            ),

            Text::make('Сообщение', 'message_label'),
            Text::make('Флаг', 'flag')
                ->changePreview(fn (string $value): string => $this->moderationFlag($value))
                ->badge(fn (string $value): Color => $this->moderationFlagColor($value)),
            Number::make('Скор', 'score')->step(0.001),
            Text::make('Действие', 'action')
                ->changePreview(fn (string $value): string => $this->moderationAction($value))
                ->badge(fn (string $value): Color => $this->moderationActionColor($value)),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Действие', 'action')
                ->options(['allow' => 'Пропущено', 'warn' => 'Предупреждение', 'block' => 'Заблокировано'])
                ->nullable(),
            Select::make('Флаг', 'flag')
                ->options([
                    'hate' => 'Вражда', 'sexual' => 'Сексуальное', 'violence' => 'Насилие',
                    'self-harm' => 'Самоповреждение', 'spam' => 'Спам', 'other' => 'Другое',
                ])
                ->nullable(),
        ];
    }
}
