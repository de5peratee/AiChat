<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Moderation\Pages;

use App\Models\ModerationRecord;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use App\MoonShine\Resources\Moderation\ModerationResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * Карточка срабатывания модератора: полный текст сообщения и переход в чат.
 *
 * @extends DetailPage<ModerationResource>
 */
final class ModerationDetailPage extends DetailPage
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

            Text::make('Сообщение', 'message_label'),

            BelongsTo::make(
                'Чат',
                'chat',
                formatted: static fn ($model): string => $model?->title ?? '—',
                resource: ChatResource::class,
            ),

            Textarea::make('Текст сообщения', 'message_content')->readonly(),

            Text::make('Флаг', 'flag')
                ->changePreview(fn (string $value): string => $this->moderationFlag($value))
                ->badge(fn (string $value): Color => $this->moderationFlagColor($value)),

            Number::make('Скор', 'score')->step(0.001),

            Text::make('Действие', 'action')
                ->changePreview(fn (string $value): string => $this->moderationAction($value))
                ->badge(fn (string $value): Color => $this->moderationActionColor($value)),

            Date::make('Когда', 'created_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Открыть чат')
                ->setUrl(fn (ModerationRecord $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'chats',
                    'pageUri' => 'detail',
                    'resourceItem' => $item->chat_id,
                ]))
                ->canSee(fn (ModerationRecord $item): bool => $item->chat_id !== null)
                ->primary()
                ->icon('chat-bubble-left-right'),
        );
    }
}
