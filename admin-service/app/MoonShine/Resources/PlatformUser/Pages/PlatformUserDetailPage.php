<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser\Pages;

use App\Models\PlatformUser;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\MoonShineAuth;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * Карточка пользователя: полные данные + быстрые действия (тариф, 18+, админ, пароль).
 * Любое изменение через модель чистит кэш пользователя в chat-service (observer).
 *
 * @extends DetailPage<PlatformUserResource>
 */
final class PlatformUserDetailPage extends DetailPage
{
    public function getUriKey(): string
    {
        return 'detail';
    }

    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make('Имя', 'name'),
            Email::make('E-mail', 'email'),
            Text::make('Тариф', 'plan')
                ->badge(fn (string $value): Color => $value === 'pro' ? Color::PRIMARY : Color::GRAY),
            Text::make('18+', 'age_confirmed')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::GRAY),
            Text::make('Админ', 'is_admin')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::INFO : Color::GRAY),

            Number::make('Баланс кредитов', 'credits_balance'),
            Number::make('Чатов', 'chats_count'),
            Number::make('Персон', 'user_personas_count'),
            Text::make('Аватар (ссылка)', 'avatar_url'),
            Preview::make('Превью аватара', 'avatar_url')->image(),

            Textarea::make('Последние движения кредитов', 'recent_ledger')->readonly(),
            Textarea::make('Последние чаты', 'recent_chats')->readonly(),

            Date::make('Регистрация', 'created_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Редактировать')
                ->setUrl(fn (PlatformUser $item): string => route('moonshine.resource.page', [
                    'resourceUri' => 'users',
                    'pageUri' => 'form',
                    'resourceItem' => $item->getKey(),
                ]))
                ->primary()
                ->icon('pencil-square'),

            ActionButton::make('Сбросить пароль')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.password', $item->getKey()))
                ->withConfirm('Сбросить пароль?', 'Будет сгенерирован новый временный пароль (покажется один раз).', 'Сбросить', method: HttpMethod::POST)
                ->warning()
                ->icon('key')
                ->canSee(fn (): bool => MoonShineAuth::getGuard()->user()?->isSuperAdmin() === true),

            ActionButton::make('Переключить тариф')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.plan', $item->getKey()))
                ->withConfirm('Переключить тариф?', 'Free ↔ Pro.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('currency-dollar'),

            ActionButton::make('Переключить 18+')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.age', $item->getKey()))
                ->withConfirm('Подтвердить/снять 18+?', 'Доступ к NSFW-мирам.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('shield-check'),

            ActionButton::make('Переключить админ-права')
                ->setUrl(fn (PlatformUser $item): string => route('admin.users.admin', $item->getKey()))
                ->withConfirm('Изменить админ-права?', 'Доступ к панели управления.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('wrench-screwdriver'),
        );
    }
}
