<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser\Pages;

use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

/**
 * @extends FormPage<PlatformUserResource>
 */
final class PlatformUserFormPage extends FormPage
{
    public function getUriKey(): string
    {
        return 'form';
    }

    public function getTitle(): string
    {
        return 'Пользователь';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->readonly(),
            Text::make('Имя', 'name')->required(),
            Email::make('E-mail', 'email')->readonly()->hint('E-mail меняется только самим пользователем'),
            Select::make('Тариф', 'plan')->options(['free' => 'Free', 'pro' => 'Pro'])->required(),
            Switcher::make('18+ подтверждён', 'age_confirmed')->default(1),
            Switcher::make('Админ', 'is_admin')->default(1),
            Url::make('Аватар (ссылка)', 'avatar_url')->nullable(),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(mixed $item): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'plan' => ['required', 'in:free,pro'],
            'age_confirmed' => ['boolean'],
            'is_admin' => ['boolean'],
            'avatar_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
