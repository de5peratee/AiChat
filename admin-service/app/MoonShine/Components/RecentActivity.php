<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use App\Models\AdminActivity;
use Illuminate\Support\Collection;
use MoonShine\UI\Components\MoonShineComponent;

/** Последние действия администраторов (журнал аудита). */
final class RecentActivity extends MoonShineComponent
{
    protected string $view = 'admin.recent-activity';

    public function __construct(private readonly int $limit = 8)
    {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        /** @var Collection<int, AdminActivity> $items */
        $items = AdminActivity::query()->orderByDesc('id')->limit($this->limit)->get();

        return [
            'items' => $items,
            'total' => AdminActivity::query()->count(),
        ];
    }
}
