<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\CreditsLedger\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\CreditsLedger\CreditsLedgerResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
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
            Number::make('Баланс', 'balance_after')
                ->badge(fn (int $value): Color => $value > 0 ? Color::SUCCESS : Color::ERROR),
            Date::make('Когда', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }
}
