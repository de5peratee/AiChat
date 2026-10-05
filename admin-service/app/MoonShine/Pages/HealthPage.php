<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\AdminUser;
use App\MoonShine\Components\SystemHealthList;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\MoonShineAuth;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Layout\Box;

#[SkipMenu]
final class HealthPage extends Page
{
    public function getTitle(): string
    {
        return 'Состояние системы';
    }

    public function getUriKey(): string
    {
        return 'health';
    }

    /**
     * @return list<ComponentContract>
     */
    protected function components(): iterable
    {
        $user = MoonShineAuth::getGuard()->user();
        $isSuper = $user instanceof AdminUser && $user->isSuperAdmin();

        return [
            Box::make('Компоненты системы', array_filter([
                ActionButton::make('Очистить кеш', route('admin.system.cache-clear'))
                    ->withConfirm('Очистить кеш?', 'Кеш приложения админки будет сброшен.', 'Очистить', method: HttpMethod::POST)
                    ->secondary()
                    ->icon('arrow-path')
                    ->canSee(fn (): bool => $isSuper),
                SystemHealthList::make(),
            ])),
        ];
    }
}
