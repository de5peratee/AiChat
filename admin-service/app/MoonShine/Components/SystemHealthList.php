<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use App\Services\SystemHealth;
use MoonShine\UI\Components\MoonShineComponent;

/**
 * Полный список проверок состояния системы (страница «Состояние системы»).
 */
final class SystemHealthList extends MoonShineComponent
{
    protected string $view = 'admin.system-health';

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        $health = app(SystemHealth::class);
        $checks = $health->checks((bool) request()->boolean('fresh'));

        $groups = [];
        foreach ($checks as $check) {
            $groups[$check['group']][] = $check;
        }

        return [
            'groups' => $groups,
            'summary' => $health->summary($checks),
            'overall' => $health->overall($checks),
            'checkedAt' => now()->format('d.m.Y H:i:s'),
        ];
    }
}
