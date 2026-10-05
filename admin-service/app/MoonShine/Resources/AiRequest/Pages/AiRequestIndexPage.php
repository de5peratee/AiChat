<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiRequest\Pages;

use App\Models\ChatRecord;
use App\MoonShine\Resources\AiRequest\AiRequestResource;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<AiRequestResource>
 */
final class AiRequestIndexPage extends IndexPage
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
                formatted: static fn (?ChatRecord $model): string => $model?->title ?? '—',
                resource: ChatResource::class,
            ),
            Text::make('Провайдер', 'provider')
                ->badge(fn (string $value): Color => $value === 'fake' ? Color::GRAY : Color::PRIMARY),
            Text::make('Модель', 'model'),
            Text::make('Цель', 'purpose'),
            Number::make('In', 'tokens_in'),
            Number::make('Out', 'tokens_out'),
            Number::make('Латентность, мс', 'latency_ms'),
            Text::make('Статус', 'status')
                ->changePreview(fn (string $value): string => $this->aiStatus($value))
                ->badge(fn (string $value): Color => $this->aiStatusColor($value)),
            Text::make('Ошибка', 'error')->changePreview(fn (?string $value): string => $value ? mb_strimwidth($value, 0, 60, '…') : '—'),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            DateRange::make('Когда', 'created_at')->nullable(),

            Select::make('Статус', 'status')
                ->options(['ok' => 'Успех', 'error' => 'Ошибка', 'pending' => 'В обработке'])
                ->nullable(),
            Select::make('Провайдер', 'provider')
                ->options(['fake' => 'fake', 'openai' => 'openai', 'anthropic' => 'anthropic'])
                ->nullable(),
        ];
    }
}
