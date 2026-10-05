<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use MoonShine\UI\Components\MoonShineComponent;

/** Простой список «параметр — значение» для страницы «О системе». */
final class InfoList extends MoonShineComponent
{
    protected string $view = 'admin.info-list';

    /**
     * @param  list<array{label:string,value:string,detail?:string}>  $rows
     */
    public function __construct(
        private readonly string $title,
        private readonly array $rows,
    ) {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        return ['title' => $this->title, 'rows' => $this->rows];
    }
}
