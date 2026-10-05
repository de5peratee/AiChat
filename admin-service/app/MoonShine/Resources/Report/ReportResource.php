<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Report;

use App\Models\ReportRecord;
use App\MoonShine\Resources\BaseResource;
use App\MoonShine\Resources\Report\Pages\ReportDetailPage;
use App\MoonShine\Resources\Report\Pages\ReportIndexPage;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Жалобы (chat_db.reports). Read-only список с действиями модерации
 * «Принять/Отклонить» — статус пересчитывается в chat-service.
 *
 * @extends BaseResource<ReportRecord, ReportIndexPage, null, ReportDetailPage>
 */
#[Icon('flag')]
final class ReportResource extends BaseResource
{
    protected string $model = ReportRecord::class;

    protected string $column = 'reason';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Жалобы';
    }

    public function getUriKey(): string
    {
        return 'reports';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            ReportIndexPage::class,
            ReportDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'reason'];
    }
}
