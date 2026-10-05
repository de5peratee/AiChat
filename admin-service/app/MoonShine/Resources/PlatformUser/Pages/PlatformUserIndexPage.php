<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\MoonShineAuth;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

/**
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

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Пароль')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.password', $item->getKey()))
                ->withConfirm('Сбросить пароль?', 'Будет сгенерирован новый временный пароль (покажется один раз).', 'Сбросить', method: HttpMethod::POST)
                ->warning()
                ->icon('key')
                ->canSee(fn (): bool => MoonShineAuth::getGuard()->user()?->isSuperAdmin() === true),

            ActionButton::make('Тариф')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.plan', $item->getKey()))
                ->withConfirm('Переключить тариф?', 'Free ↔ Pro.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('currency-dollar'),

            ActionButton::make('18+')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.age', $item->getKey()))
                ->withConfirm('Подтвердить/снять 18+?', 'Доступ к NSFW-мирам.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('shield-check'),

            ActionButton::make('Админ')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.admin', $item->getKey()))
                ->withConfirm('Изменить админ-права?', 'Доступ к панели управления.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('wrench-screwdriver'),
        );
    }
}
