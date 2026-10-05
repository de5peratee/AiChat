<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\CreditsLedger\Pages;

use App\Models\CreditsLedgerRecord;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use App\MoonShine\Resources\CreditsLedger\CreditsLedgerResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

/**
 * Карточка движения кредитов: детали записи и переход к пользователю.
 *
 * @extends DetailPage<CreditsLedgerResource>
 */
final class CreditsLedgerDetailPage extends DetailPage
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
                'Пользователь',
                'user',
                formatted: static fn ($model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),

            Number::make('Изменение (Δ)', 'delta')->badge(fn (int $value): Color => $value >= 0 ? Color::SUCCESS : Color::ERROR),
            Text::make('Причина', 'reason'),
            Text::make('Тип ссылки', 'ref_type')
                ->changePreview(fn (?string $value): string => $this->creditRefType($value)),
            Number::make('ID ссылки', 'ref_id'),
            Number::make('Баланс после', 'balance_after'),
            Number::make('Текущий баланс', 'user_balance'),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Открыть пользователя')
                ->setUrl(fn (CreditsLedgerRecord $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'users',
                    'pageUri' => 'detail',
                    'resourceItem' => $item->user_id,
                ]))
                ->canSee(fn (CreditsLedgerRecord $item): bool => $item->user_id !== null)
                ->primary()
                ->icon('user'),
        );
    }
}
