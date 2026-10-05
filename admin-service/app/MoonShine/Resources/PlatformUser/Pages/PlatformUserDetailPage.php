<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser\Pages;

use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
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

            Textarea::make('Последние движения кредитов', 'recent_ledger')->readonly(),
            Textarea::make('Последние чаты', 'recent_chats')->readonly(),

            Date::make('Регистрация', 'created_at')->format('d.m.Y H:i'),
        ];
    }
}
