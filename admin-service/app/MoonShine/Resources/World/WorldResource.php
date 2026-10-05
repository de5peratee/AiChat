<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World;

use App\Models\WorldRecord;
use App\MoonShine\Resources\BaseResource;
use App\MoonShine\Resources\World\Pages\WorldDetailPage;
use App\MoonShine\Resources\World\Pages\WorldFormPage;
use App\MoonShine\Resources\World\Pages\WorldIndexPage;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Миры (world_db.worlds, read-only) — связывает чаты, жалобы и владельцев.
 *
 * @extends BaseResource<WorldRecord, WorldIndexPage, null, WorldDetailPage>
 */
#[Icon('globe-alt')]
final class WorldResource extends BaseResource
{
    protected string $model = WorldRecord::class;

    protected string $column = 'title';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Миры';
    }

    public function getUriKey(): string
    {
        return 'worlds';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            WorldIndexPage::class,
            WorldFormPage::class,
            WorldDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'title'];
    }
}
