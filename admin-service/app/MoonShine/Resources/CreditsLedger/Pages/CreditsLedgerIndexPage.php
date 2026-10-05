<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\CreditsLedger\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\CreditsLedger\CreditsLedgerResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

/**
 * @extends IndexPage<CreditsLedgerResource>
 */
final class CreditsLedgerIndexPage extends IndexPage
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
                'Пользователь',
                'user',
                formatted: static fn (?PlatformUser $model): string => $model?->name ?? '—',
                resource: PlatformUserResource::class,
            ),
            Number::make('Δ', 'delta')->sortable(),
            Text::make('Причина', 'reason'),
            Text::make('Тип ссылки', 'ref_type'),
            Number::make('ID ссылки', 'ref_id'),
            Number::make('Баланс после', 'balance_after')
                ->badge(fn (int $value): Color => $value > 0 ? Color::SUCCESS : Color::ERROR),
            Number::make('Текущий баланс', 'user_balance'),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            DateRange::make('Период', 'created_at')->nullable(),
            Text::make('Причина', 'reason')->nullable(),
        ];
    }

    protected function topRightButtons(): ListOf
    {
        return parent::topRightButtons()->add(
            ActionButton::make('Начислить')
                ->setUrl(route('admin.credits.topup'))
                ->withConfirm(
                    'Начислить кредиты',
                    'Баланс увеличится, в журнале появится запись.',
                    'Начислить',
                    fields: [
                        Number::make('ID пользователя', 'user_id')->required(),
                        Number::make('Сумма', 'amount')->required()->default(100),
                        Text::make('Причина', 'reason')->nullable(),
                    ],
                    method: HttpMethod::POST,
                )
                ->primary()
                ->icon('plus'),
        );
    }
}
