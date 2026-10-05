<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Activity;

use App\Models\AdminActivity;
use App\MoonShine\Resources\Activity\Pages\ActivityDetailPage;
use App\MoonShine\Resources\Activity\Pages\ActivityIndexPage;
use App\MoonShine\Resources\BaseResource;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Журнал действий администраторов (admin_db.admin_activity): audit log.
 *
 * @extends BaseResource<AdminActivity, ActivityIndexPage, null, ActivityDetailPage>
 */
#[Icon('clock')]
final class ActivityResource extends BaseResource
{
    protected string $model = AdminActivity::class;

    protected string $column = 'created_at';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    protected int $itemsPerPage = 30;

    public function getTitle(): string
    {
        return 'Журнал действий';
    }

    public function getUriKey(): string
    {
        return 'activity';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            ActivityIndexPage::class,
            ActivityDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['description', 'user_name', 'subject_type', 'action'];
    }
}
