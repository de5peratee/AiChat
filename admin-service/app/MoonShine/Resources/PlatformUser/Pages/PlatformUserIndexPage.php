<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser\Pages;

use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
 * Список пользователей — только данные и фильтры, действия доступны в карточке.
 *
 * @extends IndexPage<PlatformUserResource>
 */
final class PlatformUserIndexPage extends IndexPage
{
    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Имя', 'name')->sortable(),
            Email::make('E-mail', 'email')->sortable(),
            Text::make('Тариф', 'plan')
                ->badge(fn (string $value): Color => $value === 'pro' ? Color::PRIMARY : Color::GRAY),
            Text::make('18+', 'age_confirmed')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::GRAY),
            Text::make('Админ', 'is_admin')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::INFO : Color::GRAY),
            Number::make('Баланс', 'credits_balance'),
            Number::make('Чатов', 'chats_count'),
            Number::make('Персон', 'user_personas_count'),
            Date::make('Регистрация', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Тариф', 'plan')
                ->options(['free' => 'Free', 'pro' => 'Pro'])
                ->nullable(),
            Select::make('18+', 'age_confirmed')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
            Select::make('Админ', 'is_admin')
                ->options([1 => 'Да', 0 => 'Нет'])
                ->nullable(),
        ];
    }
}
