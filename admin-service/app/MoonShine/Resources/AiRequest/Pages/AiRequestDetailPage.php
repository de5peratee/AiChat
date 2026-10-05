<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiRequest\Pages;

use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\MoonShine\Resources\AiRequest\AiRequestResource;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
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
 * Карточка AI-запроса: полный текст ошибки, токены, переход в чат.
 *
 * @extends DetailPage<AiRequestResource>
 */
final class AiRequestDetailPage extends DetailPage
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

            BelongsTo::make(
                'Чат',
                'chat',
                formatted: static fn (?ChatRecord $model): string => $model?->title ?? '—',
                resource: ChatResource::class,
            ),

            Text::make('Провайдер', 'provider'),
            Text::make('Модель', 'model'),
            Text::make('Цель', 'purpose'),
            Number::make('Токены (вход)', 'tokens_in'),
            Number::make('Токены (выход)', 'tokens_out'),
            Number::make('Латентность, мс', 'latency_ms'),
            Text::make('Статус', 'status')
                ->changePreview(fn (string $value): string => $this->aiStatus($value))
                ->badge(fn (string $value): Color => $this->aiStatusColor($value)),
            Textarea::make('Ошибка', 'error')->readonly(),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Открыть чат')
                ->setUrl(fn (AiRequestRecord $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'chats',
                    'pageUri' => 'detail',
                    'resourceItem' => $item->chat_id,
                ]))
                ->canSee(fn (AiRequestRecord $item): bool => $item->chat_id !== null)
                ->primary()
                ->icon('chat-bubble-left-right'),
        );
    }
}
