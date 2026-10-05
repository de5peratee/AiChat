<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use MoonShine\Laravel\MoonShineAuth;
use MoonShine\Laravel\Pages\ProfilePage;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Tabs;
use MoonShine\UI\Components\Tabs\Tab;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\PasswordRepeat;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

/**
 * Кастомный профиль админа: служебная информация (роль, даты) + форма
 * (имя, e-mail, аватар-ссылка, смена пароля). Наследует ProfilePage —
 * MoonShine ProfileController сам применит эти поля (POST /admin/profile).
 */
final class AdminProfilePage extends ProfilePage
{
    protected function components(): iterable
    {
        $user = MoonShineAuth::getGuard()->user() ?? MoonShineAuth::getModel();

        return [
            Box::make('Служебная информация', [
                Heading::make('Роль: '.($user->moonshineUserRole?->name ?? 'Администратор')),
                Heading::make('Доступ: полный'),
                Heading::make('Создан: '.($user->created_at?->format('d.m.Y H:i') ?? '—')),
                Heading::make('Изменён: '.($user->updated_at?->format('d.m.Y H:i') ?? '—')),
            ]),
            $this->getForm(),
            ...$this->getPushedComponents(),
        ];
    }

    protected function fields(): iterable
    {
        return [
            Box::make([
                Tabs::make([
                    Tab::make('Профиль', [
                        ID::make()->readonly(),
                        Text::make('Имя', 'name')->required(),
                        Email::make('E-mail', 'email')->required(),
                        Url::make('Аватар (ссылка)', 'avatar')->nullable(),
                    ]),

                    Tab::make('Безопасность', [
                        Heading::make('Смена пароля'),
                        Password::make('Новый пароль', 'password')
                            ->eye()
                            ->nullable()
                            ->customAttributes(['autocomplete' => 'new-password']),
                        PasswordRepeat::make('Повторите пароль', 'password_repeat')
                            ->eye()
                            ->nullable()
                            ->customAttributes(['autocomplete' => 'confirm-password']),
                    ]),
                ]),
            ]),
        ];
    }

    public function getTitle(): string
    {
        return 'Профиль администратора';
    }
}
