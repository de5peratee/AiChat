<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\MoonShine\Components\SystemHealthList;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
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
        return [
            Box::make('Компоненты системы', [SystemHealthList::make()]),
        ];
    }
}
