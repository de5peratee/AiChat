<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use MoonShine\UI\Components\MoonShineComponent;
use MoonShine\UI\Traits\Components\WithColumnSpan;

/** Карточка показателя: значение + динамика к предыдущему периоду (реальные данные). */
final class StatCard extends MoonShineComponent
{
    use WithColumnSpan;

    protected string $view = 'admin.stat-card';

    public function __construct(
        private readonly string $label,
        private readonly string|int $value,
        private readonly ?string $delta = null,
        private readonly ?string $hint = null,
        private readonly string $icon = 'chart-bar',
        private readonly bool $positive = true,
        private readonly ?string $url = null,
    ) {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        return [
            'label' => $this->label,
            'value' => $this->value,
            'delta' => $this->delta,
            'hint' => $this->hint,
            'icon' => $this->icon,
            'positive' => $this->positive,
            'url' => $this->url,
            'columnSpanValue' => $this->getColumnSpanValue(),
            'adaptiveColumnSpanValue' => $this->getAdaptiveColumnSpanValue(),
        ];
    }
}
